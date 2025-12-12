<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class Artdinamicafeaturesinlist extends Module
{
    public function __construct()
    {
        $this->name = 'artdinamicafeaturesinlist';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Artdinamica';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Artdinamica Features in List');
        $this->description = $this->l('Muestra ciertas características en las miniaturas de productos.');
    }

    public function install()
    {
        return parent::install() &&
            $this->registerHook('displayProductPriceBlock');
    }

    public function uninstall()
    {
        return Configuration::deleteByName('ARTD_FEATURES_LIST') &&
            parent::uninstall();
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitArtdinamicafeaturesinlist')) {
            $features_selected = [];
            foreach (Feature::getFeatures($this->context->language->id) as $feature) {
                if (Tools::getValue('features_selected_' . $feature['id_feature'])) {
                    $features_selected[] = (int)$feature['id_feature'];
                }
            }

            Configuration::updateValue('ARTD_FEATURES_LIST', json_encode($features_selected));

            // ✅ Agrega mensaje de confirmación
            $output .= $this->displayConfirmation($this->l('La configuración ha sido guardada correctamente.'));
        }

        $output .= $this->renderForm();

        return $output;
    }

    public function renderForm()
    {
        $features = Feature::getFeatures($this->context->language->id);
        $saved = json_decode(Configuration::get('ARTD_FEATURES_LIST'), true) ?: [];

        $inputs = [
            [
                'type' => 'checkbox',
                'label' => $this->l('Selecciona las características a mostrar'),
                'name' => 'features_selected',
                'values' => [
                    'query' => $features,
                    'id' => 'id_feature',
                    'name' => 'name',
                ],
            ]
        ];

        $form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Configuración del módulo'),
                ],
                'input' => $inputs,
                'submit' => [
                    'title' => $this->l('Guardar'),
                    'class' => 'btn btn-default pull-right',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int)Configuration::get('PS_LANG_DEFAULT');
        $helper->title = $this->displayName;
        $helper->submit_action = 'submitArtdinamicafeaturesinlist';

        // ✅ Corrige el formato de los valores marcados
        foreach ($saved as $id_feature) {
            $helper->fields_value['features_selected_' . $id_feature] = true;
        }

        return $helper->generateForm([$form]);
    }


    public function hookDisplayProductPriceBlock($params)
    {
        if (
            $params['type'] !== 'before_price' ||
            empty($params['product']) ||
            $this->context->controller->php_self !== 'category'
        ) {
            return '';
        }

        
        $product = new Product($params['product']['id_product'], false, $this->context->language->id);
        $selectedFeatures = json_decode(Configuration::get('ARTD_FEATURES_LIST'), true) ?: [];
        $productFeatures = $product->getFrontFeatures($this->context->language->id);

        $displayFeatures = [];

        foreach ($productFeatures as $feature) {
            if (in_array($feature['id_feature'], $selectedFeatures)) {
                // Solo añade si aún no se ha agregado esa característica
                if (!isset($displayFeatures[$feature['id_feature']])) {
                    $displayFeatures[$feature['id_feature']] = $feature['value'];
                }
            }
        }


        $this->context->smarty->assign([
            'feature_values' => $displayFeatures,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/displayProductPriceBlock.tpl');
    }
}
