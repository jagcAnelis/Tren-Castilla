/**
 * This program is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software Foundation,
 * either version 3 of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see https://www.gnu.org/licenses/.
 */
jQuery(document).ready(function () {

    function disableForm(form_id) {
        jQuery('input', form_id).each(function (event) {
            this.disabled = true;
        });
        jQuery('select', form_id).each(function (event) {
            this.disabled = true;
        });
        jQuery('button', form_id).each(function (event) {
            if (this.id == 'copyOfficeContent' || this.id == 'copyCityPaqContent') {
                this.disabled = false;
            } else {
                this.disabled = true;
            }
        });
        jQuery('textarea', form_id).each(function (event) {
            this.disabled = true;
        });
    }

    function enableForm(form_id) {
        jQuery('input', form_id).each(function (event) {
            this.disabled = false;
        });
        jQuery('select', form_id).each(function (event) {
            this.disabled = false;
        });
        jQuery('button', form_id).each(function (event) {
            this.disabled = false;
        });
        jQuery('textarea', form_id).each(function (event) {
            this.disabled = false;
        });
    }

    function getActiveTab(n, type) {
        let tab = 'desc_tab';
        let el = jQuery('#customs_correos_container' + type + ' #customs_code_' + n);
        let classAttr = el.attr('class'); // puede ser undefined si no existe

        if (classAttr) {
            let classList = classAttr.split(/\s+/);
            jQuery.each(classList, function (index, item) {
                if (item === 'active') {
                    addingDesc = false;
                    addingTarriffCode = true;
                    tab = 'code_tab';
                    return false; // rompe el each
                }
            });
        }

        return tab;
    }

    function showCustomsCode(n, type) {
        jQuery('#customs_correos_container' + type + ' #customs_desc_tab_' + n).addClass('hidden-block');
        jQuery('#customs_correos_container' + type + ' #customs_code_tab_' + n).removeClass('hidden-block');
    }

    function setCustomsCodeActive(n, type) {
        jQuery('#customs_correos_container' + type + ' #customs_desc_' + n).removeClass('active');
    }

    function showCustomsDesc(n, type) {
        jQuery('#customs_correos_container' + type + ' #customs_desc_tab_' + n).removeClass('hidden-block');
        jQuery('#customs_correos_container' + type + ' #customs_code_tab_' + n).addClass('hidden-block');
    }

    function setCustomsDescActive(n, type) {
        jQuery('#customs_correos_container' + type + ' #customs_code_' + n).removeClass('active');
    }

    function generateReturn(event) {
        jQuery('#generateReturnButton').prop('disabled', true);
        jQuery('#processingReturnButtonMsg').removeClass('hidden-block');
        jQuery('#generateReturnButtonMsg').addClass('hidden-block');

        var order_id = jQuery('#id_order_hidden').val();
        let order_reference = jQuery('#order_reference').val();
        var order_form = getFormData('order_form');
        var expedition_number = '';
        let parsed_data = '';
        var id_sender = jQuery('#senderSelect').val();
        var selected_carrier = jQuery('#input_select_carrier_return').find('option:selected');
        let id_product = jQuery('#input_select_carrier_return').val();
        var company = selected_carrier.data('company');
        let needPickup = (company == 'CEX') ? 'S' : 'N';

        /* Recogemos los datos de todos los bultos */
        let info_bulto = {};
        let i = 1;
        jQuery('.container-bultos-return').each(function () {
            var reference = jQuery('.container-bulto-info').find('input[name^="packageRef"]').val();
            var weight = jQuery(this).find('input[name^="packageWeight"]').val();
            var large = jQuery(this).find('input[name^="packageLarge"]').val();
            var width = jQuery(this).find('input[name^="packageWidth"]').val();
            var height = jQuery(this).find('input[name^="packageHeight"]').val();
            var observations = '';

            info_bulto[i] = { 
                reference: reference,
                weight: weight,
                large: large,
                width: width,
                height: height,
                observations, observations
            };

            i++;
        });
        
        info_bulto = JSON.stringify(info_bulto);
        
        let pickupDateRegister = jQuery('#return_pickup_date').val();
        let pickupFromRegister = jQuery('#return_sender_from_time').val();
        let pickupToRegister   = jQuery('#return_sender_to_time').val();

        var data = {
            ajax: true,
            token: static_token,
            action: 'generateReturn',
            order_id: order_id,
            order_reference: order_reference,
            id_product: id_product,
            company: company,
            delivery_mode: 'return',
            needPickup: needPickup,
            order_form: order_form,
            id_sender: id_sender,
            info_bulto: info_bulto,
            pickupDateRegister: pickupDateRegister,
            pickupFromRegister: pickupFromRegister,
            pickupToRegister: pickupToRegister
        };

        var rand = 'rand=' + new Date().getTime();
        var ajaxtrue = '&ajax=true';
        jQuery.ajax({
            url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
            type: 'POST',
            data: data,
            cache: false,
            processData: true,
            error: function(xhr, status, error) {
                let errors = '<ul class="mb-0">';

                if (xhr.status == 500 && xhr.responseJSON.codigoRetorno == 500 || xhr.responseJSON.codigoRetorno == 1) {
                    errors += '<li>' + xhr.responseJSON.mensajeRetorno + '</li>';
                } else {
                    // Hacemos lista de errores
                    xhr.responseJSON.forEach((error) => {
                        errors += '<li>' + error.mensajeRetorno + '</li>';
                    });
                }
                errors += '</ul>';

                jQuery('#success_register_return').addClass('hidden-block');
                jQuery('#error_register_return strong').html(errors);
                jQuery('#error_register_return').removeClass('hidden-block');

                jQuery('#processingReturnButtonMsg').addClass('hidden-block');
                jQuery('#generateReturnButtonMsg').removeClass('hidden-block');
                jQuery('#generateReturnButton').prop('disabled', false);
                
            },
            success: function (parsed_data) {

                jQuery('#error_register_return').addClass('hidden-block');
                jQuery('#generate-return-container').addClass('hidden-block');
                jQuery('#general-return-pickup-container').removeClass('hidden-block');
                jQuery('#cancel-return-container').removeClass('hidden-block');
                jQuery('.container-bultos-return').addClass('hidden-block');
                jQuery('#return-status').text('Prerregistrado');
                jQuery('#generateReturnButton').addClass('hidden-block');
                jQuery('#cancelReturnButton').removeClass('hidden-block');
                jQuery('#save-return-pickup-container').removeClass('hidden-block');
                // changeOrderStatusFromSelector(parsed_data['changeStatus']);

                if (parsed_data['codigoRetorno'] == 0) {
                    let return_codes = '';
                    parsed_data['bultos'].forEach(function (item, index) {
                        let num_bulto = index + 1;
                        return_codes = return_codes + '<span class="return-done-info-text">' + 'Bulto ' + num_bulto + ': ' + item.shipping_number + '<span><br>';
                        expedition_number = item.exp_number;
                    });

                    jQuery('.shipping-numbers-container-return').html(return_codes);
                    jQuery('#return-done-info').removeClass('hidden-block');
                    jQuery('#select_label_return_options').removeClass('hidden-block');
                    jQuery('#success_register_return').addClass('hidden-block');
                    jQuery('#return_exp_number_hidden').val(parsed_data['expedition_number']);
                    jQuery('#pickup_return_code_hidden').val(parsed_data['cod_pickup']);

                if (company == 'CEX') {
                    location.reload();
                }
            } else {
                jQuery('#success_register_return').addClass('hidden-block');
                jQuery('#generate-return-container').removeClass('hidden-block');
                jQuery('#cancel-return-container').addClass('hidden-block');
                jQuery('.container-bultos-return').removeClass('hidden-block');
                jQuery('#error_register_return').removeClass('hidden-block');
                jQuery('#cancelReturnButton').addClass('hidden-block');
                jQuery('#error_register_return strong').html(parsed_data.mensajeRetorno);
                jQuery('#generateReturnButtonMsg').prop('disabled', false);
            }

            jQuery('#processingReturnButtonMsg').addClass('hidden-block');
            jQuery('#generateReturnButtonMsg').removeClass('hidden-block');
            jQuery('#generateReturnButton').prop('disabled', false);

                // parsed_data = JSON.parse(data);
                // mensajeRetorno = '';
                // if (parsed_data['errores'].length != 0) {
                //     var mensajeRetorno = '';
                //     parsed_data['errores'].forEach(function (item) {
                //         if (item.codigoRetorno == null) {
                //             mensajeRetorno = 'ERROR 18002: ' + item.mensajeRetorno + '<br>';
                //         } else {
                //             mensajeRetorno =
                //                 mensajeRetorno + 'Bulto ' + item.num_bulto + ': ' + item.mensajeRetorno + '<br>';
                //         }
                //     });
                //     jQuery('#error_register_return strong').html(mensajeRetorno);
                //     jQuery('#error_register_return').removeClass('hidden-block');
                // } else {
                //     jQuery('#error_register_return').addClass('hidden-block');
                //     jQuery('#generate-return-container').addClass('hidden-block');
                //     jQuery('#general-return-pickup-container').removeClass('hidden-block');
                //     jQuery('#cancel-return-container').removeClass('hidden-block');
                //     jQuery('.container-bultos-return').addClass('hidden-block');
                //     jQuery('#return-status').text('Prerregistrado');
                //     jQuery('#generateReturnButton').addClass('hidden-block');
                //     jQuery('#cancelReturnButton').removeClass('hidden-block');
                //     jQuery('#save-return-pickup-container').removeClass('hidden-block');

                // }

                // if (parsed_data['aciertos'].length != 0) {
                //     var return_codes = '';
                //     parsed_data['aciertos'].forEach(function (item) {
                //         return_codes =
                //             return_codes +
                //             '<span class="return-done-info-text">' +
                //             'Bulto ' +
                //             item.num_bulto +
                //             ': ' +
                //             item.shipping_number +
                //             '<span><br>';
                //         expedition_number = item.exp_number;
                //     });
                //     jQuery('.shipping-numbers-container-return').html(return_codes);
                //     jQuery('#return-done-info').removeClass('hidden-block');
                //     jQuery('#success_register_return').addClass('hidden-block');
                //     jQuery('#return_exp_number_hidden').val(expedition_number);
                //     jQuery('#pickup_return_code_hidden').val(parsed_data.codSolicitud);
                //     location.reload();
                // } else {
                //     jQuery('#success_register_return').addClass('hidden-block');
                //     jQuery('#generate-return-container').removeClass('hidden-block');
                //     jQuery('#cancel-return-container').addClass('hidden-block');
                //     jQuery('.container-bultos-return').removeClass('hidden-block');
                //     jQuery('#error_register_return').removeClass('hidden-block');
                //     jQuery('#cancelReturnButton').addClass('hidden-block');
                //     jQuery('#error_register_return strong').html(parsed_data.mensajeRetorno);
                // }

                // jQuery('#processingReturnButtonMsg').addClass('hidden-block');
                // jQuery('#generateReturnButtonMsg').removeClass('hidden-block');
            }
        });
    }

    let url_prefix_admin = window.location.protocol + '//' + window.location.host + '/';
    let pathArray = window.location.pathname.split('/');
    if (pathArray.length > 1 && pathArray[1] !== 'admin' && pathArray[1] !== '') {
        url_prefix_admin += pathArray[1] + '/';
    }

    // Ruta hacia el módulo. Se usa para la descarga de etiquetas.
    const co_path_to_module = url_prefix_admin + 'modules/correosoficial';

    const AdminOrderURLTemp = window.location.href.split('?')[0] + '/index.php?controller=AdminCorreosOficialOrder&';

    const mainContentLoaded = document.getElementById('correos_oficial_main_container');
    
    if (mainContentLoaded) {
        /* INICIALIZACIÓN */
        let init_selected_carrier = jQuery('#input_select_carrier').find('option:selected');
        let company = init_selected_carrier.data('company');
        let pickupDone = false;
        let missingData = new Object();

        // COMPROBACION VISUAL DE RECOGIDAS SEGUN CORREOS O CEX
        let container = jQuery('#masive_pickup_container');
        let inputLabel = jQuery('#orderAdminPrintLabelPickup');
        let inputPackageSize = jQuery('#orderAdminPackageSize');
        let selectedCompany = '';
        let checkbox = jQuery('#inputCheckSavePickup');

        let bultos = jQuery('#correos-num-parcels').val();
        let require_customs_doc = jQuery('#require_customs_doc_hidden').val();

        jQuery('#input_select_carrier').on('change', function () {
            let selectedOption = jQuery(this).find('option:selected');

            selectedCompany = selectedOption.data('company');
            checkCorreosOrCEX(selectedCompany);
        });

        checkbox.on('change', function () {
            let isChecked = checkbox.prop('checked');
            showContent(isChecked);
        });

        if (company == 'Correos') {
            jQuery('#inputCheckSavePickup').prop('checked', false);
            setCorreosRangeDate('pickup_date');
            setCorreosRangeDate('return_pickup_date');
        } else {
            setCEXRangeDate('pickup_date');
            setCEXRangeDate('return_pickup_date');
        }

        if (jQuery('#order_done_hidden').val()) {
            disableForm('#container_customer');
            disableForm('#container_shipping');
            disableForm('#added_values');
        }

        // Gestiona CodeAT de CEX cuando cambia customer_country
        jQuery('#customer_country').on('change', function () {
            manageCodeAT();
        });

        // Ocultamos selector de bultos dependiendo de la compañía
        let selected_carrier_return = jQuery('#input_select_carrier_return').find('option:selected');
        let return_company = selected_carrier_return.data('company');

        jQuery('#input_select_carrier_return').on('change', function () {
            var selected_carrier_return = jQuery('#input_select_carrier_return').find('option:selected');
            var company = selected_carrier_return.data('company');

            if (company == 'Correos') {
                jQuery('#save-return-pickup-container').addClass('hidden-block');
                jQuery('#generate_return_pickup').removeClass('hidden-block');
                jQuery('#correos-options-pickup-return-container').removeClass('hidden-block');
                jQuery('.correos-num-parcels-return-container').addClass('hidden-block');
            } else if (company == 'CEX'){
                jQuery('#save-return-pickup-container').removeClass('hidden-block');
                // Ocultamos el blqoue de opciones de Correos y el botón de generar recogida para CEX  ya que se hace automáticamente
                jQuery('#generate_return_pickup').addClass('hidden-block');
                jQuery('#correos-options-pickup-return-container').addClass('hidden-block');
                jQuery('.correos-num-parcels-return-container').removeClass('hidden-block');
                jQuery('#pickupReturnButton').addClass('hidden-block');
            }

            manageReturnCustomDocPackage(company);
        });

        // Para cerrar alerts sin eliminación en el DOM
        jQuery('#success_register').on('close.bs.alert', function () {
            jQuery('#success_register').addClass('hidden-block');
            return false;
        });

        jQuery('#error_register').on('close.bs.alert', function () {
            jQuery('#error_register').addClass('hidden-block');
            return false;
        });

        jQuery('#success_register_return').on('close.bs.alert', function () {
            jQuery('#success_register_return').addClass('hidden-block');
            return false;
        });

        jQuery('#error_register_return').on('close.bs.alert', function () {
            jQuery('#error_register_return').addClass('hidden-block');
            return false;
        });

        jQuery('#no_offices_zip_message').on('close.bs.alert', function () {
            jQuery('#no_offices_zip_message').addClass('hidden-block');
            return false;
        });

        jQuery('#no_citypaqs_zip_message').on('close.bs.alert', function () {
            jQuery('#no_citypaqs_zip_message').addClass('hidden-block');
            return false;
        });

        /* FUNCIONALIDAD BULTOS */

        // EventListener para formulario de bulto
        jQuery("input[type='radio']").on('change', function () {
            let index_id = jQuery(this)[0].name.indexOf('_');
            let id_radio = jQuery(this)[0].name.substring(index_id + 1, jQuery(this)[0].name.length);
            if (this.value == '0') {
                jQuery('#packageCustomDesc_' + id_radio).prop('disabled', false);
                jQuery('#packageTariffCode_' + id_radio).prop('disabled', true);
                jQuery('#packageTariffDesc_' + id_radio).prop('disabled', true);
                jQuery('#packageTariffDesc_' + id_radio).prop('required', false);
            } else {
                jQuery('#packageCustomDesc_' + id_radio).prop('disabled', true);
                jQuery('#packageTariffCode_' + id_radio).prop('disabled', false);
                jQuery('#packageTariffDesc_' + id_radio).prop('disabled', false);
                jQuery('#packageTariffDesc_' + id_radio).prop('required', true);
            }

            if (this.value == '0') {
                jQuery('#packageCustomDescReturn_' + id_radio).prop('disabled', false);
                jQuery('#packageTariffCodeReturn_' + id_radio).prop('disabled', true);
                jQuery('#packageTariffDescReturn_' + id_radio).prop('disabled', true);
                jQuery('#packageTariffDescReturn_' + id_radio).prop('required', false);
            } else {
                jQuery('#packageCustomDescReturn_' + id_radio).prop('disabled', true);
                jQuery('#packageTariffCodeReturn_' + id_radio).prop('disabled', false);
                jQuery('#packageTariffDescReturn_' + id_radio).prop('disabled', false);
                jQuery('#packageTariffDescReturn_' + id_radio).prop('required', true);
            }
        });

        // Clonación de bultos devolución
        jQuery('#correos-num-parcels-return').change(function () {
            jQuery('.container-bulto-return-cloned').remove();
            let selected = jQuery('#input_select_carrier_return').find('option:selected');
            let company = selected.data('company');

            var cloneId = 1;
            if (company == 'CEX' || (company == 'Correos' && jQuery(this).val() == 1) ) {

                for (let i = 1; i < jQuery(this).val(); i++) {
                    cloneId++;
                    id_bulto = 'containerBultoReturn_' + cloneId;
                    let clone = jQuery('#containerBultoReturn_1').clone().attr({ id: id_bulto }).addClass('container-bulto-return-cloned');
                    clone.find('.card-header').html('Devolución del paquete ' + cloneId);

                    clone.find("input[name='DescriptionRadioReturn_1']").prop('name', 'DescriptionRadioReturn_' + cloneId);

                    clone.find("select[name='packageCustomDescReturn_1']").attr('id', 'packageCustomDescReturn_' + cloneId);
                    clone.find("select[name='packageCustomDescReturn_1']").prop('name', 'packageCustomDescReturn_' + cloneId);
                    clone.find("input[name='packageTariffCodeReturn_1']").attr('id', 'packageTariffCodeReturn_' + cloneId);
                    clone.find("input[name='packageTariffCodeReturn_1']").prop('name', 'packageTariffCodeReturn_' + cloneId);
                    clone.find("input[name='packageTariffDescReturn_1']").attr('id', 'packageTariffDescReturn_' + cloneId);
                    clone.find("input[name='packageTariffDescReturn_1']").prop('name', 'packageTariffDescReturn_' + cloneId);

                    clone.find("input[name='packageWeightReturn_1']").prop('value', '');
                    clone.find("input[name='packageWeightReturn_1']").prop('name', 'packageWeightReturn_' + cloneId);

                    clone.find("input[name='packageAmountReturn_1']").prop('value', '');
                    clone.find("input[name='packageAmountReturn_1']").prop('name', 'packageAmountReturn_' + cloneId);

                    clone.find("input[name='packageLargeReturn_1']").attr('id', 'packageLargeReturn_' + cloneId);
                    clone.find("input[name='packageWidthReturn_1']").attr('id', 'packageWidthReturn_' + cloneId);
                    clone.find("input[name='packageHeightReturn_1']").attr('id', 'packageHeightReturn_' + cloneId);

                    clone.find("input[name='packageLargeReturn_1']").prop('name', 'packageLargeReturn_' + cloneId);
                    clone.find("input[name='packageWidthReturn_1']").prop('name', 'packageWidthReturn_' + cloneId);
                    clone.find("input[name='packageHeightReturn_1']").prop('name', 'packageHeightReturn_' + cloneId);

                    clone.find("textarea[name='deliveryRemarksReturn_1']").prop('name', 'deliveryRemarksReturn_' + cloneId);

                    clone.appendTo('.container-bultos-return');
                }

                // EventListener para radiobuttons al clonar formulario bulto
                jQuery("input[type='radio']").on('change', function () {
                    let index_id = jQuery(this)[0].name.indexOf('_');
                    let id_radio = jQuery(this)[0].name.substring(index_id + 1, jQuery(this)[0].name.length);
                    if (this.value == '0') {
                        jQuery('#packageCustomDescReturn_' + id_radio).prop('disabled', false);
                        jQuery('#packageTariffCodeReturn_' + id_radio).prop('disabled', true);
                        jQuery('#packageTariffDescReturn_' + id_radio).prop('disabled', true);
                        jQuery('#packageTariffDescReturn_' + id_radio).prop('required', false);
                    } else {
                        jQuery('#packageCustomDescReturn_' + id_radio).prop('disabled', true);
                        jQuery('#packageTariffCodeReturn_' + id_radio).prop('disabled', false);
                        jQuery('#packageTariffDescReturn_' + id_radio).prop('disabled', false);
                        jQuery('#packageTariffDescReturn_' + id_radio).prop('required', true);
                    }
                });
            }
        });

        // Cambio de peso total
        jQuery('#total_weight').change(function () {
            // Actualiza peso bulto 1
            jQuery('#packageWeight_1').val(jQuery('#total_weight').val());
        });
        

        // Clonación de bultos
        jQuery('#correos-num-parcels').change(function () {
            let selected = jQuery('#input_select_carrier').find('option:selected');
            let carrier_type = selected.data('carrier_type');
            let max_packages = selected.data('max_packages');
            let company = selected.data('company');

            jQuery('.container-bulto-cloned').remove();

            if (jQuery(this).val() == 1 && company != 'CEX') {
                jQuery('.all-packages-equal-container').addClass('hidden-block');
                jQuery('#partial_delivery_container').addClass('hidden-block');
            } else {
                jQuery('.all-packages-equal-container').removeClass('hidden-block');
                jQuery('#partial_delivery_container').removeClass('hidden-block');
            }

            if (jQuery(this).val() > 1) {
                jQuery('#total_weight').prop('disabled', true);
                jQuery("input[id^='packageWeight_']").prop('disabled', false);
            }else{
                jQuery('#total_weight').prop('disabled', false);
                jQuery("input[id^='packageWeight_']").prop('disabled', true);
            }

            let cloneId = 1;
            let id_bulto;
            for (let i = 1; i < jQuery(this).val(); i++) {
                cloneId++;
                id_bulto = 'containerBulto_' + cloneId;

                // Clonación de formulario sin eventos. Se asigna id único a cada campo
                let clone = jQuery('#containerBulto_1').clone(true, true).attr({ id: id_bulto }).addClass('container-bulto-cloned');
                clone.find('.card-header').html('Bulto ' + cloneId);

                clone.find('#DescriptionRadioDesc_1').attr('id', 'DescriptionRadioDesc_' + cloneId);
                clone.find('#DescriptionRadioTariff_1').attr('id', 'DescriptionRadioTariff_' + cloneId);

                clone.find("input[name='DescriptionRadio_1']").prop('name', 'DescriptionRadio_' + cloneId);

                clone.find("select[name='packageCustomDesc_1']").attr('id', 'packageCustomDesc_' + cloneId);
                clone.find("select[name='packageCustomDesc_1']").prop('name', 'packageCustomDesc_' + cloneId);
                clone.find("input[name='packageTariffCode_1']").attr('id', 'packageTariffCode_' + cloneId);
                clone.find("input[name='packageTariffCode_1']").prop('name', 'packageTariffCode_' + cloneId);
                clone.find("input[name='packageTariffDesc_1']").attr('id', 'packageTariffDesc_' + cloneId);
                clone.find("input[name='packageTariffDesc_1']").prop('name', 'packageTariffDesc_' + cloneId);

                clone.find("input[name='packageRef_1']").prop('value', '');
                clone.find("input[name='packageRef_1']").prop('name', 'packageRef_' + cloneId);

                clone.find("input[name='packageLarge_1']").prop('name', 'packageLarge_' + cloneId);
                clone.find("input[name='packageWidth_1']").prop('name', 'packageWidth_' + cloneId);
                clone.find("input[name='packageHeight_1']").prop('name', 'packageHeight_' + cloneId);

                clone.find("textarea[name='deliveryRemarks_1']").prop('name', 'deliveryRemarks_' + cloneId);

                /**
                 * Tabs de documentación aduanera
                 */
                clone.find('#tabs_customs_doc_1').attr('id', 'tabs_customs_doc_' + cloneId);

                clone.find('#customs_desc_1').attr('data-number', cloneId);
                clone.find('#customs_code_1').attr('data-number', cloneId);

                clone.find('#add_description_1').attr('data-number', cloneId);
                clone.find('#del_description_1').attr('data-number', cloneId);

                clone.find('#add_description_1').prop('disabled', false);
                clone.find('#add_description_1').attr('id', 'add_description_' + cloneId);
                clone.find('#del_description_1').attr('id', 'del_description_' + cloneId);

                clone.find('#added_customs_description_1').html('');
                clone.find('#added_customs_description_1').attr('id', 'added_customs_description_' + cloneId);

                clone.find('#customs_desc_tab_1').attr('id', 'customs_desc_tab_' + cloneId);
                clone.find('#customs_code_tab_1').attr('id', 'customs_code_tab_' + cloneId);

                clone.find('#customs_desc_1').attr('id', 'customs_desc_' + cloneId);
                clone.find('#customs_code_1').attr('id', 'customs_code_' + cloneId);

                clone.find("input[name='packageWeight_1']").prop('value', '');
                clone.find("input[name='packageWeight_1']").attr('id', 'packageWeight_' + cloneId);
                clone.find("input[name='packageWeight_1']").prop('name', 'packageWeight_' + cloneId);

                clone.find("input[name='packageWeightDesc_1']").prop('value', '');
                clone.find("input[name='packageWeightDesc_1']").attr('id', 'packageWeightDesc_' + cloneId);
                clone.find("input[name='packageWeightDesc_1']").prop('name', 'packageWeightDesc_' + cloneId);

                clone.find("input[name='packageAmount_1']").prop('value', '');
                clone.find("input[name='packageAmount_1']").attr('id', 'packageAmount_' + cloneId);
                clone.find("input[name='packageAmount_1']").prop('name', 'packageAmount_' + cloneId);

                clone.find("input[name='packageUnits_1']").prop('value', '');
                clone.find("input[name='packageUnits_1']").prop('name', 'packageUnits_' + cloneId);
                clone.find('#packageUnits_1').attr('id', 'packageUnits_' + cloneId);

                clone.appendTo('.container-bultos');

                co_DescriptionCounter[cloneId] = 1;
            }

            // EventListener para radiobuttons al clonar formulario bulto
            jQuery("input[type='radio']").on('change', function () {
                let index_id = jQuery(this)[0].name.indexOf('_');
                let id_radio = jQuery(this)[0].name.substring(index_id + 1, jQuery(this)[0].name.length);
                if (this.value == '0') {
                    jQuery('#packageCustomDesc_' + id_radio).prop('disabled', false);
                    jQuery('#packageTariffCode_' + id_radio).prop('disabled', true);
                    jQuery('#packageTariffDesc_' + id_radio).prop('disabled', true);
                    jQuery('#packageTariffDesc_' + id_radio).prop('required', false);
                } else {
                    jQuery('#packageCustomDesc_' + id_radio).prop('disabled', true);
                    jQuery('#packageTariffCode_' + id_radio).prop('disabled', false);
                    jQuery('#packageTariffDesc_' + id_radio).prop('disabled', false);
                    jQuery('#packageTariffDesc_' + id_radio).prop('required', true);
                }
            });

            if (carrier_type == 'international' && jQuery(this).val() > max_packages) {
                jQuery('.alert-max-packages').removeClass('hidden-block');

                jQuery('#all_packages_equal').prop('disabled', true);
                jQuery('#all_packages_equal').prop('checked', true);

                jQuery('.container-bulto').each(function () {
                    if (jQuery(this)[0].id != 'containerBulto_1') {
                        jQuery('input', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', true);
                        });
                        jQuery('textarea', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', true);
                        });
                        jQuery('select', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', true);
                        });
                        jQuery('.card', this).addClass('package-off');
                    }
                });
            } else {
                jQuery('.alert-max-packages').addClass('hidden-block');
                jQuery('#all_packages_equal').prop('checked', false);
            }
        });

        // Todos los bultos iguales
        jQuery('#all_packages_equal').on('click', function () {
            if (jQuery(this).is(':checked')) {

                // Peso Total
                jQuery('#total_weight').prop('disabled', false);
                
                var pesoBulto1 = jQuery('#packageWeight_1').val();
                jQuery('#packageWeight_1').prop('disabled', true);
                
                jQuery('.container-bulto').each(function () {
                    // Verificar que no sea el primer contenedor ni un contenedor de devoluciones
                    if (jQuery(this)[0].id !== 'containerBulto_1' && 
                        !jQuery(this)[0].id.includes('returns_container')) {
                        // Deshabilitar los campos
                        jQuery('input', jQuery(this)).prop('disabled', true);
                        jQuery('textarea', jQuery(this)).prop('disabled', true);
                        jQuery('select', jQuery(this)).prop('disabled', true);
                        
                        // Copiar el peso del bulto 1
                        jQuery('#' + jQuery(this)[0].id.replace('containerBulto', 'packageWeight')).val(pesoBulto1);
                        
                        jQuery('.card', this).addClass('package-off');
                    }
                });
            } else {

                // Peso Total
                if (jQuery('#correos-num-parcels').val() > 1) {
                    jQuery('#total_weight').prop('disabled', true);
                }

                jQuery('#packageWeight_1').prop('disabled', false);

                jQuery('.container-bulto').each(function () {
                    if (jQuery(this)[0].id !== 'containerBulto_1' && 
                        !jQuery(this)[0].id.includes('returns_container')) {

                        jQuery('input', jQuery(this)).prop('disabled', false);
                        jQuery('textarea', jQuery(this)).prop('disabled', false);
                        jQuery('select', jQuery(this)).prop('disabled', false);
                        
                        jQuery('.card', this).removeClass('package-off');
                    }
                });
            }
        });

        /**
         * Cambio de País en bloque Destinatario
         */
        jQuery('#customer_country').on('change', function(e){
            let destination = jQuery(this).val();
            
            // $cp_source, $cp_dest, $country_source, $country_dest
            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            let data = {
                action: 'RequireCustom',
                ajax: true,
                token: static_token,
                action: 'RequireCustom',
                cp_source: jQuery('#order_form input[name="sender_cp"]').val(),
                cp_dest: jQuery('#order_form input[name="customer_cp"]').val(), 
                country_source: jQuery('#order_form input[name="sender_country"]').val(),
                country_dest: jQuery('#order_form select[name="customer_country"]').val(),
            };

            jQuery.ajax({
                url: AdminOrderURLTemp + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                success: function (data) {
                    let parsed_data = JSON.parse(data);
                    if (parsed_data['require_custom']  == true) {
                        /** @todo Pendiente lógica Requiere aduanas */
                        jQuery('#customs_correos_container_shipping').removeClass('hidden-block');
                        // Marcamos el pedido como "Requiere aduanas"
                        jQuery('#order_form input[name="require_customs_doc"]').val(1);
                    } else {
                        jQuery('#customs_correos_container_shipping').addClass('hidden-block');
                    }
                }
            });
        });

        /* FUNCIONALIDAD OFICINA */
        jQuery('#changeOffice').on('click', function (e) {
            jQuery('.change-container-office').toggle();
            jQuery('#mapOffice').hide();
        });

        jQuery('#searchOfficeButton').on('click', function (event) {
            jQuery('#office-list').find('option').remove();

            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');

            let postcode = jQuery('#input_cp_office').val();

            // Dimensiones bulto 1
            let depth = $('input[name="packageLarge_1"]').val();
            let width = $('input[name="packageWidth_1"]').val();
            let height = $('input[name="packageHeight_1"]').val();

            // Totales
            let cart_total = $('input[name="pudocex_cart_total"]').val();
            let total_weight = $('input[name="pudocex_total_weight"]').val();
            let country = $('input[name="pudocex_country"]').val();

            jQuery.ajax({
                url: CorreosOficialCheckoutModuleFront,
                type: 'POST',
                data: {
                    ajax: true,
                    token: static_token,
                    action: 'SearchOfficeByPostalCode',
                    company: company,
                    postcode: postcode,
                    depth: depth,
                    width: width,
                    height: height,
                    cart_total: cart_total,
                    total_weight: total_weight,
                    country: country,
                    cart_id: '',
                    sender_id: jQuery('#senderSelect').val()
                },
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    jQuery('.map-info-office').hide();
                    jQuery('#mapOffice').hide();
                    jQuery('#inputSelectOffices').hide();
                    jQuery('#office-list').hide();
                    document.getElementById('office_address').value = '';
                    document.getElementById('office_city').value = '';
                    document.getElementById('office_cp').value = '';
                    document.getElementById('cod_office').value = '';
                    jQuery('#no_offices_zip_message').removeClass('hidden-block');
                },
                success: function (parsed_data) {

                    let dir_office, loc_office, cp_office, cod_office;

                    parsed_data.forEach(function (location, index, array) {

                        if (index == 0) {

                            dir_office = location.address;
                            loc_office = location.city;
                            cp_office  = location.zipcode;
                            cod_office = location.reference;

                            // Informamos los campos ocultos con la primera oficina cuando hacemos click con el botón Buscar (3)
                            jQuery('#reference_code').val(cod_office);
                            jQuery('#request_data').val(JSON.stringify(location.data));

                            document.getElementById('dir-office').innerHTML = dir_office;
                            document.getElementById('loc-office').innerHTML = loc_office;
                            document.getElementById('cp-office').innerHTML = cp_office;
                            document.getElementById('cod_office').value = cod_office;

                            document.getElementById('office_address').value = dir_office;
                            document.getElementById('office_city').value = loc_office;
                            document.getElementById('office_cp').value = cp_office;

                            const myLatLng = {
                                lat: parseFloat(location.data.latitudeETRS89),
                                lng: parseFloat(location.data.longitudeETRS89),
                            };

                            if (typeof google !== 'undefined') {
                                let marker = new google.maps.Marker({
                                    position: myLatLng,
                                    title: location.name,
                                });
                                marker.setMap(mapOffice);
                                mapOffice.setCenter(myLatLng);
                                mapOffice.setZoom(14);
                            }
                        }

                        jQuery('#inputSelectOffices').append('<option value=' + index + '>' + location.name + '</option>');
                    });

                    // Acciones cuando cambia el selector de Oficinas
                    jQuery('#inputSelectOffices').on('change', function (e) {

                        let locationSelected = parsed_data[jQuery(this).val()];

                        dir_office = locationSelected.address;
                        loc_office = locationSelected.city;
                        cp_office  = locationSelected.zipcode;
                        cod_office = locationSelected.reference;

                        // Informamos los campos ocultos cambiar el selector de Oficinas (1)
                        jQuery('#reference_code').val(cod_office);
                        jQuery('#request_data').val(JSON.stringify(locationSelected.data));

                        document.getElementById('dir-office').innerHTML = dir_office;
                        document.getElementById('loc-office').innerHTML = loc_office;
                        document.getElementById('cp-office').innerHTML = cp_office;
                        document.getElementById('cod_office').value = cod_office;

                        document.getElementById('office_address').value = dir_office;
                        document.getElementById('office_city').value = loc_office;
                        document.getElementById('office_cp').value = cp_office;

                        const myLatLng = {
                            lat: parseFloat(locationSelected.data.latitudETRS89),
                            lng: parseFloat(locationSelected.data.longitudETRS89),
                        };

                        if (typeof google !== 'undefined') {
                            let marker = new google.maps.Marker({
                                position: myLatLng,
                                title: locationSelected.name,
                            });
                            marker.setMap(mapOffice);
                            mapOffice.setCenter(myLatLng);
                            mapOffice.setZoom(14);
                        }
                    });

                    jQuery('#selectOfficeButton').on('click', function (e) {
                        
                        let locationSelected = parsed_data[jQuery('#inputSelectOffices').val()];
                        
                        jQuery('.change-container-office').hide();
                        document.getElementById('office_address').value = dir_office;
                        document.getElementById('office_city').value = loc_office;
                        document.getElementById('office_cp').value = cp_office;
                        document.getElementById('cod_office').value = cod_office;

                        // Informamos los campos ocultos cuando hacemos click con el botón Seleccionar Oficina (2)
                        jQuery('#reference_code').val(cod_office);
                        jQuery('#request_data').val(JSON.stringify(locationSelected.data));                        
                    });

                    jQuery('#inputSelectOffices').show();
                    jQuery('#office-list').show();
                    jQuery('.map-info-office').show();
                    jQuery('#mapOffice').show();
                    jQuery('#no_offices_zip_message').addClass('hidden-block');

                },
            });
            event.preventDefault();
        });

        /* FUNCIONALIDAD CITYPAQ */
        jQuery('#changeCityPaq').on('click', function (e) {
            jQuery('.change-container-citypaq').toggle();
            jQuery('#mapCityPaq').hide();
        });

        jQuery('#searchCityPaqButton').on('click', function (event) {
            jQuery('#citypaq-list').find('option').remove();

            let postcode = jQuery('#input_cp_citypaq').val();

            jQuery.ajax({
                url: CorreosOficialCheckoutModuleFront,
                type: 'POST',
                data: {
                    ajax: true,
                    token: static_token,
                    action: 'SearchCityPaqByPostalCode',
                    postcode: postcode,
                    sender_id: jQuery('#senderSelect').val()
                },
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    jQuery('.map-info-citypaq').hide();
                    jQuery('#mapCityPaq').hide();
                    jQuery('#inputSelectCityPaqs').hide();
                    jQuery('#citypaq-list').hide();
                    document.getElementById('citypaq_address').value = '';
                    document.getElementById('citypaq_city').value = '';
                    document.getElementById('citypaq_cp').value = '';
                    document.getElementById('cod_homepaq').value = '';
                    jQuery('#no_citypaqs_zip_message').removeClass('hidden-block');   
                },
                success: function (parsed_data) {

                    let dir_citypaq, loc_citypaq, cp_citypaq, cod_homepaq;

                    parsed_data.forEach(function (location, index, array) {

                        jQuery('#inputSelectCityPaqs').append('<option value=' + index + '>' + location.name + '</option>');

                        if (index == 0) {

                            dir_citypaq = location.address;
                            loc_citypaq = location.city;
                            cp_citypaq  = location.zipcode;
                            cod_homepaq = location.reference;

                            // Informamos los campos ocultos con el primer CityPaq cuando hacemos click con el botón Buscar (3)
                            jQuery('#reference_code').val(cod_homepaq);
                            jQuery('#request_data').val(JSON.stringify(location.data));

                            document.getElementById('dir-citypaq').innerHTML = dir_citypaq;
                            document.getElementById('loc-citypaq').innerHTML = loc_citypaq;
                            document.getElementById('cp-citypaq').innerHTML  = cp_citypaq;
                            document.getElementById('cod_homepaq').value     = cod_homepaq;

                            document.getElementById('citypaq_address').value = dir_citypaq;
                            document.getElementById('citypaq_city').value    = loc_citypaq;
                            document.getElementById('citypaq_cp').value      = cp_citypaq;

                            const myLatLng = {
                                lat: parseFloat(location.data.latitudeETRS89),
                                lng: parseFloat(location.data.longitudeETRS89),
                            };

                            if (typeof google !== 'undefined') {
                                let marker = new google.maps.Marker({
                                    position: myLatLng,
                                    title: location.name,
                                });
                                marker.setMap(mapCityPaq);
                                mapCityPaq.setCenter(myLatLng);
                                mapCityPaq.setZoom(14);
                            }
                        }
                    });

                    // Acciones cuando cambia el selector de CityPaq
                    jQuery('#inputSelectCityPaqs').on('change', function (e) {

                        let locationSelected = parsed_data[jQuery(this).val()];

                        dir_citypaq = locationSelected.address;
                        loc_citypaq = locationSelected.city;
                        cp_citypaq  = locationSelected.zipcode;
                        cod_homepaq = locationSelected.reference;

                        // Informamos los campos ocultos cambiar el selector de CityPaqs (1)
                        jQuery('#reference_code').val(cod_homepaq);
                        jQuery('#request_data').val(JSON.stringify(locationSelected.data));

                        document.getElementById('dir-citypaq').innerHTML = dir_citypaq;
                        document.getElementById('loc-citypaq').innerHTML = loc_citypaq;
                        document.getElementById('cp-citypaq').innerHTML  = cp_citypaq;
                        document.getElementById('cod_homepaq').value     = cod_homepaq;

                        document.getElementById('citypaq_address').value = dir_citypaq;
                        document.getElementById('citypaq_city').value    = loc_citypaq;
                        document.getElementById('citypaq_cp').value      = cp_citypaq;

                        const myLatLng = {
                            lat: parseFloat(locationSelected.data.latitudETRS89),
                            lng: parseFloat(locationSelected.data.longitudETRS89),
                        };

                        if (typeof google !== 'undefined') {
                            let marker = new google.maps.Marker({
                                position: myLatLng,
                                title: locationSelected.name,
                            });
                            marker.setMap(mapCityPaq);
                            mapCityPaq.setCenter(myLatLng);
                            mapCityPaq.setZoom(14);
                        }
                    });

                    jQuery('#inputSelectCityPaqs').show();
                    jQuery('#citypaq-list').show();
                    jQuery('#no_citypaqs_zip_message').addClass('hidden-block');
                    jQuery('.map-info-citypaq').show();
                    jQuery('#mapCityPaq').show();


                    jQuery('#selectCityPaqButton').on('click', function (e) {
                        let locationSelected = parsed_data[jQuery('#inputSelectCityPaqs').val()];

                        jQuery('.change-container-citypaq').hide();
                        document.getElementById('citypaq_address').value = dir_citypaq;
                        document.getElementById('citypaq_city').value = loc_citypaq;
                        document.getElementById('citypaq_cp').value = cp_citypaq;
                        document.getElementById('cod_homepaq').value = cod_homepaq;

                        // Informamos los campos ocultos cuando hacemos click con el botón Seleccionar CityPaq (2)
                        jQuery('#reference_code').val(cod_homepaq);
                        jQuery('#request_data').val(JSON.stringify(locationSelected.data));
                    });
                },
            });
            event.preventDefault();
        });

        /* FUNCIONALIDAD PUDO CEX */
        jQuery('#changePudoCEX').on('click', function (e) {
            jQuery('.change-container-pudocex').toggle();
            jQuery('#mapPudoCEX').hide();
        });

        jQuery('#searchPudocexButton').on('click', function (event) {
            jQuery('#pudocex-list').find('option').remove();

            let postcode = jQuery('#input_cp_pudocex').val();

            // Dimensiones bulto 1
            let depth = $('input[name="packageLarge_1"]').val();
            let width = $('input[name="packageWidth_1"]').val();
            let height = $('input[name="packageHeight_1"]').val();

            // Totales
            let cart_total = $('input[name="pudocex_cart_total"]').val();
            let total_weight = $('input[name="pudocex_total_weight"]').val();
            let country = $('input[name="pudocex_country"]').val();

            jQuery.ajax({
                url: CorreosOficialCheckoutModuleFront,
                type: 'POST',
                data: {
                    ajax: true,
                    token: static_token,
                    action: 'SearchPudoCEXByPostalCode',
                    postcode: postcode,
                    depth: depth,
                    width: width,
                    height: height,
                    cart_total: cart_total,
                    total_weight: total_weight,
                    country: country,
                    cart_id: '',
                    sender_id: jQuery('#senderSelect').val()
                },
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    jQuery('.map-info-pudocex').hide();
                    jQuery('#mapPudoCEX').hide();
                    jQuery('#inputSelectPudocexs').hide();
                    jQuery('#pudocex-list').hide();
                    document.getElementById('pudocex_address').value = '';
                    document.getElementById('pudocex_city').value = '';
                    document.getElementById('pudocex_cp').value = '';
                    document.getElementById('cod_pudocex').value = '';
                    jQuery('#no_pudocexs_zip_message').removeClass('hidden-block');   
                },
                success: function (parsed_data) {

                    let dir_citypaq, loc_citypaq, cp_citypaq, cod_homepaq;

                    parsed_data.forEach(function (location, index, array) {

                        jQuery('#inputSelectPudocexs').append('<option value=' + index + '>' + location.name + '</option>');

                        if (index == 0) {

                            dir_pudocex = location.address;
                            loc_pudocex = location.city;
                            cp_pudocex  = location.zipcode;
                            cod_pudocex = location.reference;

                            // Informamos los campos ocultos con el primer CityPaq cuando hacemos click con el botón Buscar (3)
                            jQuery('#reference_code').val(cod_pudocex);
                            jQuery('#request_data').val(JSON.stringify(location.data));

                            document.getElementById('dir-pudocex').innerHTML = dir_pudocex;
                            document.getElementById('loc-pudocex').innerHTML = loc_pudocex;
                            document.getElementById('cp-pudocex').innerHTML  = cp_pudocex;
                            document.getElementById('cod_pudocex').value     = cod_pudocex;

                            document.getElementById('pudocex_address').value = dir_pudocex;
                            document.getElementById('pudocex_city').value    = loc_pudocex;
                            document.getElementById('pudocex_cp').value      = cp_pudocex;

                            const myLatLng = {
                                lat: parseFloat(location.data.latitudeETRS89),
                                lng: parseFloat(location.data.longitudeETRS89),
                            };

                            if (typeof google !== 'undefined') {
                                let marker = new google.maps.Marker({
                                    position: myLatLng,
                                    title: location.name,
                                });
                                marker.setMap(mapPudoCEX);
                                mapPudoCEX.setCenter(myLatLng);
                                mapPudoCEX.setZoom(14);
                            }
                        }
                    });

                    // Acciones cuando cambia el selector de CityPaq
                    jQuery('#inputSelectPudocexs').on('change', function (e) {

                        let locationSelected = parsed_data[jQuery(this).val()];

                        dir_pudocex = locationSelected.address;
                        loc_pudocex = locationSelected.city;
                        cp_pudocex  = locationSelected.zipcode;
                        cod_pudocex = locationSelected.reference;

                        // Informamos los campos ocultos cambiar el selector de pudocex (1)
                        jQuery('#reference_code').val(cod_pudocex);
                        jQuery('#request_data').val(JSON.stringify(locationSelected.data));

                        document.getElementById('dir-pudocex').innerHTML = dir_pudocex;
                        document.getElementById('loc-pudocex').innerHTML = loc_pudocex;
                        document.getElementById('cp-pudocex').innerHTML  = cp_pudocex;
                        document.getElementById('cod_pudocex').value     = cod_pudocex;

                        document.getElementById('pudocex_address').value = dir_pudocex;
                        document.getElementById('pudocex_city').value    = loc_pudocex;
                        document.getElementById('pudocex_cp').value      = cp_pudocex;

                        const myLatLng = {
                            lat: parseFloat(locationSelected.data.latitudETRS89),
                            lng: parseFloat(locationSelected.data.longitudETRS89),
                        };

                        if (typeof google !== 'undefined') {
                            let marker = new google.maps.Marker({
                                position: myLatLng,
                                title: locationSelected.name,
                            });
                            marker.setMap(mapPudoCEX);
                            mapPudoCEX.setCenter(myLatLng);
                            mapPudoCEX.setZoom(14);
                        }
                    });

                    jQuery('#inputSelectPudocexs').show();
                    jQuery('#pudocex-list').show();
                    jQuery('#no_pudocex_zip_message').addClass('hidden-block');
                    jQuery('.map-info-pudocex').show();
                    jQuery('#mapPudoCEX').show();


                    jQuery('#selectPudocexButton').on('click', function (e) {
                        let locationSelected = parsed_data[jQuery('#inputSelectPudocexs').val()];

                        jQuery('.change-container-pudocex').hide();
                        document.getElementById('pudocex_address').value = dir_pudocex;
                        document.getElementById('pudocex_city').value = loc_pudocex;
                        document.getElementById('pudocex_cp').value = cp_pudocex;
                        document.getElementById('cod_pudocex').value = cod_pudocex;

                        // Informamos los campos ocultos cuando hacemos click con el botón Seleccionar pudocex (2)
                        jQuery('#reference_code').val(cod_pudocex);
                        jQuery('#request_data').val(JSON.stringify(locationSelected.data));
                    });
                },
            });
            event.preventDefault();
        });

        /* FUNCIONALIDAD VALORES AÑADIDOS */
        let ibanNumber;

        // Gestiona cuenta bancaria
        jQuery('#bank_acc_number').on('click', function () {
            if (jQuery('#bank_acc_number').val().substring(0, 4) === '****') {
                ibanNumber = jQuery('#bank_acc_number').val();
            }
            jQuery('#bank_acc_number').val('');
        });

        jQuery('#bank_acc_number').on('blur', function () {
            if (jQuery('#bank_acc_number').val() == '') {
                jQuery('#bank_acc_number').val(ibanNumber);
            }
        });

        // Contrareembolso
        jQuery('#contrareembolsoCheckbox').on('click', function () {
            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');
            if (jQuery(this).is(':checked')) {
                if (company == 'Correos') {
                    jQuery('#cash_on_delivery_value_container').removeClass('hidden-block');
                    jQuery('#bank_acc_number_container').removeClass('hidden-block');
                } else {
                    jQuery('#cash_on_delivery_value_container').removeClass('hidden-block');
                    jQuery('#bank_acc_number_container').addClass('hidden-block');
                }
            } else {
                jQuery('#cash_on_delivery_value_container').addClass('hidden-block');
                jQuery('#bank_acc_number_container').addClass('hidden-block');
            }
        });

        // Seguro
        jQuery('#seguroCheckbox').on('click', function () {
            if (jQuery(this).is(':checked')) {
                jQuery('.seguro-info').removeClass('hidden-block');
            } else {
                jQuery('.seguro-info').addClass('hidden-block');
            }
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                           PREREGISTRO DE ENVÍO EN PEDIDOS                            //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        /* Añadimos una nueva regla que compruebe que las dimensiones son 10x15x1 como mínimo,
        es decir, que sean mayores que 0, uno mayor que 10 y otro mayor de 15 */
        jQuery.validator.addMethod(
            'dimensionesValidadas',
            function (value, element) {
                // comprobamos que el carrier seleccionado se paq ligera o city paq, si no no validamos estos campos
                let carriers_default_dimensions = ['S0179', 'S0176', 'S0178', '18', '24'];
                if (!carriers_default_dimensions.includes(jQuery('#input_select_carrier').find('option:selected').val())) {
                    return true;
                }

                let container = element.closest('.container-bulto').id;
                let values = jQuery('#' + container)
                    .find('.validate-dimensions')
                    .map(function () {
                        return parseInt(jQuery(this).val());
                    })
                    .get();

                let mayorQue0 = values.every((num) => num > 0);
                let mayorQue10 = false;
                let mayorQue15 = false;

                for (let i = values.length - 1; i > -1; i--) {
                    if (values[i] >= 15 && mayorQue15 === false) {
                        mayorQue15 = true;
                        values.splice(i, 1);
                    }
                    if (values[i] >= 10 && mayorQue10 === false) {
                        mayorQue10 = true;
                        values.splice(i, 1);
                    }
                }

                return mayorQue0 && mayorQue10 && mayorQue15;
            },
            
            // Mensaje de error
            typeof window.valuesDimensionDefault === 'undefined'
                ? 'The minimum dimensions of a shipment are 15 x 10 x 1 cm.'
                : window.valuesDimensionDefault
                );

        // Para añdir la regla de validación dinámicamente hacemos uso de esta class "validate-dimensions"
        jQuery.validator.addClassRules('validate-dimensions', { dimensionesValidadas: true });

        // Preregistro de envío
        jQuery('#order_form').validate({
            onkeyup: function (element) {
                jQuery(element).valid();
            },

            rules: {
                // DESTINATARIO
                customer_firstname: {
                    required: function (element) {
                        return jQuery('#order_form #customer_company').val() == '';
                    },
                    maxlength: 40,
                },
                customer_lastname: {
                    required: false,
                    maxlength: 40,
                },
                customer_company: {
                    required: function (element) {
                        return jQuery('#order_form #customer_firstname').val() == '';
                    },
                    maxlength: 40,
                },
                customer_contact: {
                    required: false,
                    maxlength: 40,
                },
                customer_address: {
                    required: true,
                    maxlength: 300,
                },
                customer_city: {
                    required: true,
                    maxlength: 40,
                },
                customer_cp: {
                    required: false,
                    maxlength: 8,
                },
                customer_email: {
                    required: false,
                    email: true,
                    maxlength: 50,
                },
                customer_dni: {
                    required: false,
                    maxlength: 15,
                    validate_nif_cif_nie: false,
                },
                order_reference: {
                    required: false,
                    maxlength: 20,
                },
                desc_reference_1: {
                    required: false,
                    maxlength: 100,
                },
                desc_reference_2: {
                    required: false,
                    maxlength: 100,
                },
                code_at: {
                    required: false,
                    maxlength: 30,
                },
                // VALORES AÑADIDOS
                cash_on_delivery_value: {
                    required: false,
                    number: true,
                    maxlength: 6,
                },
                insurance_value: {
                    required: false,
                    number: true,
                    maxlength: 100,
                },
                bank_acc_number: {
                    required: false,
                    maxlength: 34,
                    validate_acc_iban: false,
                },
                total_weight: {
                    required: true,
                    number: true,
                },
                packageWeight_1: {
                    required: true,
                    number: true,
                },
                packageWeight_2: {
                    required: true,
                    number: true,
                },
                packageWeight_3: {
                    required: true,
                    number: true,
                },
                packageWeight_4: {
                    required: true,
                    number: true,
                },
                packageWeight_5: {
                    required: true,
                    number: true,
                },
                packageWeight_6: {
                    required: true,
                    number: true,
                },
                packageWeight_7: {
                    required: true,
                    number: true,
                },
                packageWeight_8: {
                    required: true,
                    number: true,
                },
                packageWeight_9: {
                    required: true,
                    number: true,
                },
                packageWeight_10: {
                    required: true,
                    number: true,
                },
                PickupDateRegister: {
                    required: function (element) {
                        const checkDateRegister = jQuery('#inputCheckSavePickup');
                        return checkDateRegister.checked;
                    },
                    date: true,
                },
                // Selector puntos de recoogida (Oficinas, CityPaqs o Pudos)
                office_address: {
                    required: function (element) {
                        const products = ['44'];
                        return products.includes(jQuery('#input_select_carrier').val())
                    },
                },
            },
            messages: {
                // DESTINATARIO
                customer_firstname: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 40 ' + characters,
                },
                customer_lastname: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 40 ' + characters,
                },
                customer_company: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 40 ' + characters,
                },
                customer_contact: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 40 ' + characters,
                },
                customer_address: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 300 ' + characters,
                },
                customer_city: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 40 ' + characters,
                },
                customer_cp: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 8 ' + characters,
                },
                customer_email: {
                    required: requiredCustomMessage,
                    email: invalidEmail,
                    maxlength: maxLengthMessage + ' 50 ' + characters,
                },
                customer_dni: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 15 ' + characters,
                    validate_nif_cif_nie: wrongDniCif,
                },
                order_reference: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 20 ' + characters,
                },
                desc_reference_1: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 100 ' + characters,
                },
                desc_reference_2: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 100 ' + characters,
                },
                code_at: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 30 ' + characters,
                },
                // VALORES AÑADIDOS
                cash_on_delivery_value: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                    maxlength: maxLengthMessage + ' 6 ' + characters,
                },
                insurance_value: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                    maxlength: maxLengthMessage + ' 100 ' + characters,
                },
                bank_acc_number: {
                    required: requiredCustomMessage,
                    maxlength: maxLengthMessage + ' 34 ' + characters,
                    validate_acc_iban: wrongACCAndIBAN,
                },
                total_weight: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_1: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_2: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_3: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_4: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_5: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_6: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_7: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_8: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_9: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                packageWeight_10: {
                    required: requiredCustomMessage,
                    number: invalidNumber,
                },
                office_address: {
                    required: requiredCustomMessage
                },
            },
            // Añadimos los grupos para que solo aparezca un mensaje por bloque de inputs
            groups: {
                valuesDimensionDefault1: 'packageLarge_1 packageWidth_1 packageHeight_1',
                valuesDimensionDefault2: 'packageLarge_2 packageWidth_2 packageHeight_2',
                valuesDimensionDefault3: 'packageLarge_3 packageWidth_3 packageHeight_3',
                valuesDimensionDefault4: 'packageLarge_4 packageWidth_4 packageHeight_4',
                valuesDimensionDefault5: 'packageLarge_5 packageWidth_5 packageHeight_5',
                valuesDimensionDefault6: 'packageLarge_6 packageWidth_6 packageHeight_6',
                valuesDimensionDefault7: 'packageLarge_7 packageWidth_7 packageHeight_7',
                valuesDimensionDefault8: 'packageLarge_8 packageWidth_8 packageHeight_8',
                valuesDimensionDefault9: 'packageLarge_9 packageWidth_9 packageHeight_9',
                valuesDimensionDefault10: 'packageLarge_10 packageWidth_10 packageHeight_10',
            },

            submitHandler: function () {
                jQuery('#processingOrderButtonMsg').removeClass('hidden-block');
                jQuery('#generateOrderButtonMsg').addClass('hidden-block');
                jQuery('#generateOrderButton').prop('disabled', true);

                let id_order = jQuery('#id_order_hidden').val();

                let order_form = getFormData('order_form');

                Object.keys(missingData).forEach(function (key) {
                    order_form[key] = missingData[key];
                });

                let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
                let company = selected_carrier.data('company');
                let delivery_mode = selected_carrier.data('carrier_type');
                let id_carrier = selected_carrier.data('id_carrier');
                let id_product = selected_carrier.data('id_product');
                let max_packages = selected_carrier.data('max_packages');
                let packages = jQuery('#correos-num-parcels').val();
                let id_sender = jQuery('#senderSelect').val();
                let added_values_cash_on_delivery = jQuery('#contrareembolsoCheckbox').is(':checked');
                let added_values_insurance = jQuery('#seguroCheckbox').is(':checked');
                let added_values_partial_delivery = jQuery('#partial_delivery').is(':checked');
                let added_values_delivery_saturday = jQuery('#delivery_saturday').is(':checked');
                let added_values_cash_on_delivery_iban = jQuery('#bank_acc_number').val();
                let added_values_cash_on_delivery_value = jQuery('#cash_on_delivery_value').val();
                let added_values_insurance_value = jQuery('#insurance_value').val();
                let all_packages_equal = jQuery('#all_packages_equal').is(':checked');
                let at_code = jQuery('#code_at').val();

                let request_data = jQuery('#request_data').val();
                let reference_code = jQuery('#reference_code').val();

                /* Recogemos los datos de todos los bultos */
                let info_bultos = {};
                document.querySelectorAll('.container-bulto-info').forEach(function (element) {
                    let reference = element.querySelector('input[name^="packageRef"]').value;
                    let weight = element.querySelector('input[name^="packageWeight"]').value == '' ? 0 : element.querySelector('input[name^="packageWeight"]').value;
                    let large = element.querySelector('input[name^="packageLarge"]').value == '' ? 0 : element.querySelector('input[name^="packageLarge"]').value;
                    let width = element.querySelector('input[name^="packageWidth"]').value == '' ? 0 : element.querySelector('input[name^="packageWidth"]').value;
                    let height = element.querySelector('input[name^="packageHeight"]').value == '' ? 0 : element.querySelector('input[name^="packageHeight"]').value;
                    let observations = element.querySelector('textarea[name^="deliveryRemarks"]').value;

                    info_bultos[element.getAttribute('id').split('_')[1]] = { reference: reference, weight: weight, large: large, width: width, height: height, observations: observations };
                });
                info_bultos = JSON.stringify(info_bultos);

                let pickupCheck = jQuery('#inputCheckSavePickup');
                let printLablPickupCheck = jQuery('#inputCheckPrintLabel');

                let needPickup = 'N';
                let PickupDateRegister = '';
                let PickupFromRegister = '';
                let PickupToRegister = '';
                let needPrintLablPickup = 'N';
                let select_input_tamanio_paquete = '';

                if (jQuery(pickupCheck).is(':checked')) {
                    needPickup = 'S';
                    PickupDateRegister = jQuery('#PickupDateRegister').val();
                    PickupFromRegister = jQuery('#PickupFromRegister').val();
                    PickupToRegister = jQuery('#PickupToRegister').val();
                    select_input_tamanio_paquete = jQuery('#input_tamanio_paquete').val();
                    if (company == 'Correos' && select_input_tamanio_paquete == 0) {
                        jQuery('#error_register strong').html('Error:  Debe seleccionar el tamaño del paquete');
                        jQuery('#error_register').removeClass('hidden-block');
                        jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                        jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                        jQuery('#generateOrderButton').prop('disabled', false);
                        return;
                    }
                    let pickupDateComplete = new Date(PickupDateRegister);
                    pickupDateComplete.setHours(23);
                    pickupDateComplete.setMinutes(59);
                    pickupDateComplete.setSeconds(59);
                    if (pickupDateComplete < new Date() || (PickupFromRegister == '00:00:00' && PickupToRegister == '00:00:00')) {
                        jQuery('#error_register strong').html('Error:  Debe seleccionar fecha y rango de horas válidos en la recogida');
                        jQuery('#error_register').removeClass('hidden-block');
                        jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                        jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                        jQuery('#generateOrderButton').prop('disabled', false);
                        return;
                    }
                }

                if (jQuery(printLablPickupCheck).is(':checked')) {
                    needPrintLablPickup = 'S';
                }

                order_form['AT_code'] = at_code;

                if (packages <= max_packages) {
                    let data = {
                        ajax: true,
                        token: static_token,
                        action: 'generateOrder',
                        id_order: id_order,
                        id_carrier: id_carrier,
                        id_product: id_product,
                        id_sender: id_sender,
                        company: company,
                        delivery_mode: delivery_mode,
                        order_form: order_form,
                        needPickup: needPickup,
                        pickupDateRegister: PickupDateRegister,
                        pickupFromRegister: PickupFromRegister,
                        pickupToRegister: PickupToRegister,
                        needPrintLablPickup: needPrintLablPickup,
                        packetSize: select_input_tamanio_paquete,
                        added_values_cash_on_delivery: added_values_cash_on_delivery,
                        added_values_insurance: added_values_insurance,
                        added_values_partial_delivery: added_values_partial_delivery,
                        added_values_delivery_saturday: added_values_delivery_saturday,
                        added_values_cash_on_delivery_iban: added_values_cash_on_delivery_iban,
                        added_values_cash_on_delivery_value: added_values_cash_on_delivery_value,
                        added_values_insurance_value: added_values_insurance_value,
                        info_bultos: info_bultos,
                        all_packages_equal: all_packages_equal,
                        request_data: request_data,
                        reference_code: reference_code
                    };
                    let rand = 'rand=' + new Date().getTime();
                    let ajaxtrue = '&ajax=true';

                    jQuery.ajax({
                        url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
                        type: 'POST',
                        data: data,
                        cache: false,
                        processData: true,
                        error: function(xhr, status, error) {
                            let errors = '<ul class="mb-0">';

                            if (xhr.status == 500 && xhr.responseJSON[0].codigoRetorno == 500) {
                                errors += '<li>' + error + '</li>';
                            } else {
                                // Hacemos lista de errores
                                xhr.responseJSON.forEach((error) => {
                                    errors += '<li>' + error.mensajeRetorno + '</li>';
                                });
                            }
                            errors += '</ul>';

                            // Mostrar errores relacionados con Excepciones
                            jQuery('#generateOrderButton').prop('disabled', false);
                            jQuery('#success_register').addClass('hidden-block');
                            jQuery('#error_register strong').html(errors);
                            jQuery('#error_register').removeClass('hidden-block');
                            jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                            jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                        },
                        success: function (parsed_data) {

                            if (parsed_data.codigoRetorno == '0') {
                                // Deshabilitamos formularios 
                                disableForm('#container_sender');
                                disableForm('#container_customer');
                                disableForm('#container_shipping');
                                disableForm('#added_values');

                                // TRATAR que hace esto? para que ocultamos el exp_number
                                jQuery('#order_exp_number_hidden').val(parsed_data.exp_number);

                                // TRATAR para que necesitamos esta variable????
                                // Verificar si la variable company
                                if (company === 'Correos') {
                                    jQuery('#correos_provider').val('Correos');
                                } else if (company === 'CEX') {
                                    jQuery('#correos_provider').val('CEX');
                                }

                                // MOSTRAR/OCULTAR Componentes
                                jQuery('#order-done-info').removeClass('hidden-block');
                                jQuery('#input_format_etiqueta_container_reimpresion').removeClass('hidden-block');
                                jQuery('.cancel-container').removeClass('hidden-block');
                                jQuery('#general-pickup-container').removeClass('hidden-block');
                                jQuery('#input_grabar_recogida_container').addClass('hidden-block');
                                jQuery('#cancelOrderButton').removeClass('hidden-block');
                                jQuery('#cancelOrderButton').prop("disabled", false);
                                jQuery('.send-container').addClass('hidden-block');

                                // Order History Table
                                jQuery('.history-container').parent().removeClass('hidden-block');
                                

                                                 
                                // Añadir números en el contenedor
                                const col_container = document.querySelector('#shipping-numbers-col');
                                col_container.innerHTML = "";

                                const p = document.createElement('p');
                                p.textContent = parsed_data.bultos.length > 1 ? "Códigos de envío:" : "Código de envío:";
                                col_container.appendChild(p);

                                const divShippingNumbers = document.createElement('div');
                                divShippingNumbers.classList.add('shipping-numbers-container');
                                col_container.appendChild(divShippingNumbers);

                                parsed_data.bultos.forEach((bulto, index) => {
                                    const span = document.createElement('span');
                                    span.classList.add('order-done-info-text');
                                    span.innerHTML = `Bulto ${index + 1}: ${bulto.shipping_number}`;
                                    divShippingNumbers.appendChild(span);
                                    divShippingNumbers.appendChild(document.createElement('br')); // Agrega un salto de línea
                                });

                                if (company == 'Correos') {
                                    jQuery('#correos-options-pickup-container').removeClass('hidden-block');
                                } else {
                                    jQuery('#correos-options-pickup-container').addClass('hidden-block');
                                }

                                // Ocultamos posibles avisos
                                jQuery('#error_register').addClass('hidden-block');
                                jQuery('#success_register').addClass('hidden-block');

                                // Componente etiquetas
                                managePrintLabel(parsed_data.bultos.length);

                                // Componente Tabla histórico seguimiento
                                setDatatableHistory();

                                // Cambiamos estado del pedido
                                changeOrderStatusFromSelector(parsed_data.changeStatus);
                        
                            }

                            // Tenemos solo Pre-Registro pero no recogida
                            if (!parsed_data.codigoRetorno && !parsed_data.codigoRetornoPick && !parsed_data.cod_pickup) {
                                if (company === 'Correos') {
                                    jQuery('#data-pickup-container').addClass('hidden-block');
                                    jQuery('#input_grabar_recogida_container').addClass('hidden-block');
                                    jQuery('#save-pickup-container').removeClass('hidden-block');
                                } else if (company === 'CEX') {
                                    jQuery('#masive_pickup_container').addClass('hidden-block');
                                    jQuery('#inputCheckSavePickup').addClass('hidden-block');
                                    jQuery('#save-pickup-container').addClass('hidden-block');
                                    jQuery('#data-pickup-container').addClass('hidden-block');
                                    jQuery('#input_grabar_recogida_container').addClass('hidden-block');
                                }

                            // Tenemos Pre-Registro y Recogida OK
                            }else if (!parsed_data.codigoRetorno && !parsed_data.codigoRetornoPick && parsed_data.cod_pickup) {
                                jQuery('#masive_pickup_container').addClass('hidden-block');
                                jQuery('#general-pickup-container').addClass('hidden-block');

                                // Recarga de página
                                location.reload();
                            
                            // Tenemos Pre-Registro y Recogida KO
                            }else if (!parsed_data.codigoRetorno && parsed_data.codigoRetornoPick && !parsed_data.cod_pickup) {
                                jQuery('#masive_pickup_container').addClass('hidden-block');

                                // Actualizamos valores de recogida
                                jQuery('#pickup_date').val(PickupDateRegister);
                                jQuery('#sender_from_time').val(PickupFromRegister);
                                jQuery('#sender_to_time').val(PickupToRegister);
                                if (jQuery(printLablPickupCheck).is(':checked')) {
                                    jQuery('#print_label').prop('checked', true);
                                }
                                jQuery('#package_type').val(select_input_tamanio_paquete);
                            }

                            // Mostramos errores si vienen
                            if (parsed_data.codigoRetorno == '1' || parsed_data.codigoRetornoPick == '1') {
                                jQuery('#generateOrderButton').prop('disabled', false);
                                jQuery('#success_register').addClass('hidden-block');
                                jQuery('#error_register strong').html(parsed_data.codigoRetorno == '1' ? parsed_data.mensajeRetorno : parsed_data.mensajeRetornoPick);
                                jQuery('#error_register').removeClass('hidden-block');
                                jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                                jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                            }

                            // if (isValidJson(data)) {
                            //     let parsed_data = JSON.parse(data);
                            //     let bultos = parsed_data.num_bultos_reg;
                            //     let pickupStatus = false;

                            //     if (parsed_data.codigoRetorno == '0') {
                            //         disableForm('#container_sender');
                            //         disableForm('#container_customer');
                            //         disableForm('#container_shipping');
                            //         disableForm('#added_values');

                            //         jQuery('#order_exp_number_hidden').val(parsed_data.exp_number);

                            //         let ship_codes = '';
                            //         parsed_data.bultos_reg.forEach(function (item) {
                            //             ship_codes = ship_codes + '<span class="order-done-info-text">' + 'Bulto ' + item.package_number + ': ' + item.shipping_number + '<span><br>';
                            //             // Actualizar tracking_number al preregistrar en Prestashop
                            //             showTrackingNumberInfo(item);
                            //         });
                            //         jQuery('.shipping-numbers-container').html(ship_codes);

                            //         jQuery('#order-done-info').removeClass('hidden-block');
                            //         jQuery('#input_format_etiqueta_container_reimpresion').removeClass('hidden-block');
                            //         jQuery('.cancel-container').removeClass('hidden-block');
                            //         jQuery('#cancelOrderButton').removeClass('hidden-block');
                            //         jQuery('.send-container').addClass('hidden-block');

                            //         if (company == 'Correos') {
                            //             jQuery('#correos-options-pickup-container').removeClass('hidden-block');
                            //             jQuery('#general-pickup-container').removeClass('hidden-block');
                            //         } else {
                            //             jQuery('#correos-options-pickup-container').addClass('hidden-block');
                            //         }

                            //         jQuery('#error_register').addClass('hidden-block');
                            //         jQuery('#success_register').addClass('hidden-block');

                            //         managePrintLabel(bultos);

                            //         setDatatableHistory();

                            //         jQuery('#save-pickup-container').addClass('hidden-block');

                            //         pickupStatus = true;
                            //     } else {
                            //         jQuery('#generateOrderButton').prop('disabled', false);
                            //         jQuery('#success_register').addClass('hidden-block');
                            //         jQuery('#error_register strong').html(parsed_data.mensajeRetorno);
                            //         jQuery('#error_register').removeClass('hidden-block');
                            //         jQuery('#processingOrderButtonMsg').removeClass('hidden-block');
                            //         jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                            //     }

                            //     if (needPickup == 'S' && parsed_data.codigoRetorno == '0' && pickupStatus) {
                            //         pickupDone = true;
                            //     }

                            //     if (!pickupDone && parsed_data.codigoRetorno == '0') {
                            //         if (company === 'Correos') {
                            //             jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                            //             jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                            //             jQuery('#data-pickup-container').addClass('hidden-block');
                            //             jQuery('#input_grabar_recogida_container').addClass('hidden-block');
                            //             jQuery('#save-pickup-container').removeClass('hidden-block');
                            //         } else if (company === 'CEX') {
                            //             jQuery('#masive_pickup_container').addClass('hidden-block');
                            //             jQuery('#inputCheckSavePickup').addClass('hidden-block');
                            //             jQuery('#save-pickup-container').addClass('hidden-block');
                            //             jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                            //             jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                            //             jQuery('#data-pickup-container').addClass('hidden-block');
                            //             jQuery('#input_grabar_recogida_container').addClass('hidden-block');
                            //         }
                            //         // Si la recogida se ha hecho correctamente y no ha devuelto ningún error
                            //     } else if (pickupDone === true && parsed_data.codigoRetorno == '0') {
                            //         location.reload();
                            //     } else {
                            //         jQuery('#data-pickup-container').removeClass('hidden-block');
                            //         jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                            //         jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                            //     }

                            //     changeOrderStatusFromSelector(parsed_data.changeStatus);

                            //     if (needPickup == 'S' && parsed_data.codigoRetorno == 1111) {
                            //         setTimeout(function () {
                            //             location.reload();
                            //         }, 5000);
                            //     }
                            // } else {
                            //     console.error('[DEBUG MODE ON] Received data is not valid JSON:', data);
                            //     jQuery('#success_register').addClass('hidden-block');
                            //     jQuery('#error_register strong').html('[DEBUG MODE ON] Received data is not valid JSON');
                            //     jQuery('#error_register').removeClass('hidden-block');
                            //     jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                            //     jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                            //     jQuery('#generateOrderButton').prop('disabled', false);                            
                            // }
                        },
                    });
                } else if (id_carrier == 0) {
                    jQuery('#error_register strong').html('Error:  Seleccione transportista antes de generar el envío');
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                    jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                    jQuery('#input_select_carrier').addClass('error');
                    jQuery('#generateOrderButton').prop('disabled', false);
                } else {
                    jQuery('#success_register').hide();
                    jQuery('#error_register strong').html('Error bultos: El transportista seleccionado no permite envíos de varios bultos');
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                    jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                    jQuery('#generateOrderButton').prop('disabled', false);
                }
            },
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                       IMPRIMIR ETIQUETA DE ENVÍO PREREGISTRADO                       //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#ReimprimirEtiquetasButton').on('click', function (event) {

            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');

            let id_order = jQuery('#id_order_hidden').val();
            let company = selected_carrier.data('company');
            let product_id = selected_carrier.data('id_product');
            let exp_number = jQuery('#order_exp_number_hidden').val();
            let sender_id = jQuery('#senderSelect').val();
            let selectedTipoEtiquetaReimpresion = jQuery('#input_tipo_etiqueta_reimpresion').val();
            let selectedFormatEtiquetaReimpresion = jQuery('#input_format_etiqueta_reimpresion').val();
            let selectedPosicionEtiquetaReimpresion = jQuery('#input_pos_etiqueta_reimpresion').val();

            jQuery('#processingPrintLabelButtonMsg').removeClass('hidden-block');
            jQuery('#PrintLabelMessageButton').addClass('hidden-block');

            let data = {
                ajax: true,
                token: static_token,
                action: 'printLabel',
                exp_number: exp_number,
                product_id: product_id,
                sender_id: sender_id,
                selectedTipoEtiquetaReimpresion: selectedTipoEtiquetaReimpresion,
                selectedFormatEtiquetaReimpresion: selectedFormatEtiquetaReimpresion,
                selectedPosicionEtiquetaReimpresion: selectedPosicionEtiquetaReimpresion,
                order_id: id_order,
                company: company,
            };
            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            if(company == 'Correos' && selectedFormatEtiquetaReimpresion == '1' ) {
                jQuery('#processingPrintLabelButtonMsg').addClass('hidden-block');
                jQuery('#PrintLabelMessageButton').removeClass('hidden-block');
                showWrongLabelFormat();
                return;
            }

            jQuery.ajax({
                url: AdminOrderURLTemp + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500 && xhr.responseJSON[0].codigoRetorno == 500) {
                        errors += '<li>' + error + '</li>';
                    } else {
                        // Hacemos lista de errores
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }
                    errors += '</ul>';

                    jQuery('#error_register strong').html(errors);
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingPrintLabelButtonMsg').addClass('hidden-block');
                    jQuery('#PrintLabelMessageButton').removeClass('hidden-block');
                },
                success: function (parsed_data) {

                    jQuery('#error_register').addClass('hidden-block');

                    if (parsed_data.codigoRetorno == '403' || parsed_data.status_code == '404') {
                        jQuery('#success_register').addClass('hidden-block');
                        jQuery('#error_register strong').html(parsed_data.mensajeRetorno);
                        jQuery('#error_register').removeClass('hidden-block');
                    } else {

                        fetch(downloadLabelUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                filename: parsed_data.filePath,
                                ajax: 1
                            }),
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Error al obtener el PDF');
                            }
                            return response.blob();
                        })
                        .then(blob => {
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = parsed_data.filePath[0].split('/').pop();
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            window.URL.revokeObjectURL(url);
                        })
                        .catch(error => {
                            console.error('Error al descargar el PDF:', error);
                            alert('Error al descargar el PDF: ' + error.message);
                        });
                        
                        //Borra archivos temporales
                        setTimeout(function () {
                            jQuery.ajax({
                                url: AdminOrderURLTemp + rand + ajaxtrue,
                                type: 'POST',
                                data: {
                                    ajax: true,
                                    token: static_token,
                                    action: 'deleteFiles',
                                },
                                cache: false,
                                processData: true,
                            });
                        }, 5000);
                    }
                    jQuery('#processingPrintLabelButtonMsg').addClass('hidden-block');
                    jQuery('#PrintLabelMessageButton').removeClass('hidden-block');
                },
            });
            event.preventDefault();
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                           IMPRIMIR DOCS ADUANA PREREGISTRO                           //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#ImprimirCN23Button').on('click', function (event) {
            handleButtonClick('CN23', 'order');
        });

        jQuery('#ImprimirCN23ButtonReturn').on('click', function (event) {
            handleButtonClick('CN23', 'return');
        });
        
        jQuery('#ImprimirDUAButton').on('click', function (event) {
            handleButtonClick('DUA', 'order');
        });
        
        jQuery('#ImprimirDDPButton').on('click', function (event) {
            handleButtonClick('DDP', 'order');
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                         CANCELACION DE PREREGISTRO DE ENVIO                          //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//
        let promiseModal;
        let revolvePromise;
        
        function showModalForOfficeAndCityPaq() {
            promiseModal = new Promise((resolve, reject) => {
                revolvePromise = resolve;
                let confirmationTitle = atention;
                let description = messageForCancelOfficeAndCityPaq;
                $('#myModalTitle').html(confirmationTitle);
                $('#myModalDescription p').html(description);
                $('#myModalActionButton').html(cancelOrderStr);
                $('#myModalCancelButton').html(cancelStr);
                $('#myModalCancelButton').removeAttr('disabled').show();
                $('#myModalActionButton').removeAttr('disabled').show();
                $('#myModalActionButton').on('click', function() {
                    revolvePromise(true);
                });
                $('#myModal').modal('show');
            });
        
            return promiseModal;
        }

        jQuery('#cancelOrderButton').on('click', function (event) {
            let oficinaOrCityPaq = false;
            let selectedValue = $('#input_select_carrier').val();

            if (selectedValue === 'S0176' || selectedValue === 'S0178' || selectedValue === 'S0236' || selectedValue === 'S0133' || selectedValue === '44' || selectedValue === '18') {
                oficinaOrCityPaq = true;
            }

            jQuery('#processingCancelOrderButtonMsg').removeClass('hidden-block');
            jQuery('#cancelOrderButtonMsg').addClass('hidden-block');
            // Eliminar tracking_number al cancelar un envío en Prestashop
            removeTrackingNumberInfo();

            let pickup_number = jQuery('#pickup_code_hidden').val();
            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');

            if (company == 'CEX' || (company == 'Correos' && (pickup_number == '' || !pickup_number))) {

                if (oficinaOrCityPaq) {
                    showModalForOfficeAndCityPaq().then(() => {
                        cancelOrder();
                        
                    });
                } else {
                    cancelOrder();
                }
            } else {
                jQuery('#success_register').addClass('hidden-block');
                jQuery('#error_register strong').html('El envío tiene una recogida grabada. Para cancelar el envío, es necesario cancelar la recogida');
                jQuery('#error_register').removeClass('hidden-block');
                jQuery('#processingCancelOrderButtonMsg').addClass('hidden-block');
                jQuery('#cancelOrderButtonMsg').removeClass('hidden-block');
            }

            event.preventDefault();
        });


        function cancelOrder() {
            let id_order = jQuery('#id_order_hidden').val();
            let lang = jQuery('#customer_country').val();
            let expedition_number = jQuery('#order_exp_number_hidden').val();
            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let id_carrier = selected_carrier.data('id_carrier');
            let company = selected_carrier.data('company');
            let id_sender = jQuery('#senderSelect').val();

            let data = {
                ajax: true,
                action: 'cancelOrder',
                id_order: id_order,
                id_carrier: id_carrier,
                company: company,
                lang: lang,
                expedition_number: expedition_number,
                id_sender: id_sender,
            };
            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminOrderURLTemp + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500 && xhr.responseJSON[0].codigoRetorno == 500) {
                        errors += '<li>' + error + '</li>';
                    } else {
                        // Hacemos lista de errores
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }
                    errors += '</ul>';

                    jQuery('#error_register strong').html(errors);
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingCancelOrderButtonMsg').addClass('hidden-block');
                    jQuery('#cancelOrderButtonMsg').removeClass('hidden-block');
                    jQuery('#cancelOrderButton').prop("disabled", false);
                },
                success: function (data) {

                    if (data.codigoRetorno == '0') {

                        jQuery('#generateOrderButton').prop('disabled', false);
                        jQuery('#myModal').modal('hide');
                        enableForm('#container_customer');
                        enableForm('#container_shipping');
                        enableForm('#added_values');

                        jQuery('#senderSelect').attr('disabled', false);
                        jQuery('#client_code').attr('disabled', true);

                        jQuery('#order-done-info').addClass('hidden-block');

                        jQuery('.cancel-container').addClass('hidden-block');
                        jQuery('.send-container').removeClass('hidden-block');

                        jQuery('#save-pickup-container').addClass('hidden-block');
                        jQuery('#data-pickup-container').hide();

                        if(data.mensajeRetorno) {
                            jQuery('#success_register strong').html(data.mensajeRetorno);
                            jQuery('#success_register').removeClass('hidden-block');
                            jQuery('#error_register').addClass('hidden-block');
                        }

                        jQuery('#input_grabar_recogida_container').removeClass('hidden-block');                        
                        jQuery('#inputCheckSavePickup').removeClass('hidden-block');
                        jQuery('#inputCheckSavePickup').prop('checked', false);

                        if(company == 'CEX') {
                            jQuery('#inputCheckSavePickup').prop('checked', true);
                            jQuery('#masive_pickup_container').removeClass('hidden-block');
                        }

                        cleanStatusDatatable();
                        changeOrderStatusFromSelector(data.changeStatus);

                        // Table Order History
                        jQuery('.history-container').parent().addClass('hidden-block');

                    } else if (data.status_code == 401) {
                        jQuery('#success_register').addClass('hidden-block');
                        jQuery('#error_register strong').html(data.mensajeRetorno);
                        jQuery('#error_register').removeClass('hidden-block');
                    } else {
                        jQuery('#success_register').addClass('hidden-block');
                        jQuery('#error_register strong').html(data.mensajeRetorno);
                        jQuery('#error_register').removeClass('hidden-block');
                    }
                    jQuery('#processingOrderButtonMsg').addClass('hidden-block');
                    jQuery('#generateOrderButtonMsg').removeClass('hidden-block');
                    jQuery('#processingCancelOrderButtonMsg').addClass('hidden-block');
                    jQuery('#cancelOrderButtonMsg').removeClass('hidden-block');
                },
            });
        }

        $('body').on('click', '#myModalCancelButton', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            $('#myModal').modal('hide');
            jQuery('#processingCancelOrderButtonMsg').addClass('hidden-block');
            jQuery('#cancelOrderButtonMsg').removeClass('hidden-block');
        });


        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                                   GENERAR RECOGIDA                                   //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#generate_pickup').on('click', function (event) {

            if (!jQuery('#package_type').val()) {
                jQuery('#package_type').addClass('error');
                return;
            }

            jQuery('#processingPickupButtonMsg').removeClass('hidden-block');
            jQuery('#pickupButtonMsg').addClass('hidden-block');
            jQuery('#generate_pickup').attr('disabled', true);

            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');
            let id_carrier = selected_carrier.data('id_carrier');
            let id_product = selected_carrier.data('id_product');

            let print_label = 0;

            if (jQuery('#print_label').is(':checked')) {
                print_label = 1;
            }

            let data = {
                ajax: true,
                action: 'generatePickup',
                mode_pickup: 'pickup',
                id_order: jQuery('#id_order_hidden').val(),
                bultos: jQuery('#correos-num-parcels').val(),
                expedition_number: jQuery('#order_exp_number_hidden').val(),
                order_reference: jQuery('#order_reference').val(),
                pickup_date: jQuery('#pickup_date').val(),
                sender_from_time: jQuery('#sender_from_time').val(),
                sender_to_time: jQuery('#sender_to_time').val(),
                sender_address: jQuery('#sender_address').val(),
                sender_city: jQuery('#sender_city').val(),
                sender_cp: jQuery('#sender_cp').val(),
                sender_name: jQuery('#sender_name').val(),
                sender_contact: jQuery('#sender_contact').val(),
                sender_phone: jQuery('#sender_phone').val(),
                sender_email: jQuery('#sender_email').val(),
                sender_nif_cif: jQuery('#sender_nif_cif').val(),
                sender_country: jQuery('#sender_country').val(),
                package_type: jQuery('#package_type').val(),
                print_label: print_label,
                company: company,
                producto: selected_carrier.val(),
                id_product: id_product,
                id_carrier: id_carrier,
                id_sender: jQuery('#senderSelect').val(),
            };

            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminOrderURLTemp + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {

                    // Hacemos lista de errores
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500) {
                        errors += '<li>' + xhr.responseJSON[0].mensajeRetorno + '</li>';
                    } else {
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }

                    errors += '</ul>';

                    jQuery('#error_register strong').html(errors);
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingPickupButtonMsg').addClass('hidden-block');
                    jQuery('#pickupButtonMsg').removeClass('hidden-block');
                    jQuery('#generate_pickup').attr('disabled', false);
                },
                success: function (data) {
                    
                    //if (!data.codigoRetorno) {
                    if (!data.codigoRetorno || data.codigoRetorno != 1) { // Alineamiento WC
                        jQuery('#pickup_code_hidden').val(data.codSolicitud);
                        location.reload();
                        return;
                    } else {
                        jQuery('#error_register strong').html(data.mensajeRetorno);
                        jQuery('#error_register').removeClass('hidden-block');
                        jQuery('#success_register').addClass('hidden-block');
                    }
                    jQuery('#processingPickupButtonMsg').addClass('hidden-block');
                    jQuery('#pickupButtonMsg').removeClass('hidden-block');
                    jQuery('#generate_pickup').attr('disabled', false);
                },
            });
            event.preventDefault();
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                                  CANCELAR RECOGIDA                                   //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#cancel_pickup').on('click', function (event) {
            jQuery('#processingCancelPickupButtonMsg').removeClass('hidden-block');
            jQuery('#pickupCancelButtonMsg').addClass('hidden-block');

            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');
            let sender_id = jQuery('#senderSelect').val();

            let data = {
                ajax: true,
                action: 'cancelPickup',
                mode_pickup: 'order',
                order_id: jQuery('#id_order_hidden').val(),
                sender_id: sender_id,
                pickup_number: jQuery('#pickup_code_hidden').val(),
                company: company
            };

            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminOrderURLTemp + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500) {
                        errors += '<li>' + xhr.responseJSON.mensajeRetorno + '</li>';
                    } else {
                        // Hacemos lista de errores
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }
                    errors += '</ul>';

                    jQuery('#success_register').addClass('hidden-block');
                    jQuery('#error_register strong').html(errors);
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingCancelPickupButtonMsg').addClass('hidden-block');
                    jQuery('#pickupCancelButtonMsg').removeClass('hidden-block');
                },
                success: function (parsed_data) {
                    if (parsed_data.codigoRetorno == '0') {
                        jQuery('#success_register strong').html(parsed_data.mensajeRetorno);
                        jQuery('#success_register').removeClass('hidden-block');
                        jQuery('#error_register').addClass('hidden-block');

                        jQuery('#pickup_code_hidden').val('');

                        jQuery('#save-pickup-container').removeClass('hidden-block');
                        jQuery('#data-pickup-container').hide();
                    } else {
                        jQuery('#error_register strong').html(parsed_data.mensajeRetorno);
                        jQuery('#error_register').removeClass('hidden-block');
                        jQuery('#success_register').addClass('hidden-block');
                    }
                    jQuery('#processingCancelPickupButtonMsg').addClass('hidden-block');
                    jQuery('#pickupCancelButtonMsg').removeClass('hidden-block');
                },
            });
            event.preventDefault();
        });

        jQuery('#generate_return_pickup').on('click', function (event) {
            generateReturnPickup();
        });

        jQuery('#cancel_return_pickup').on('click', function (event) {
            jQuery('#processingCancelReturnPickupButtonMsg').removeClass('hidden-block');
            jQuery('#returnPickupCancelButtonMsg').addClass('hidden-block');

            let selected_carrier_return = jQuery('#input_select_carrier_return').find('option:selected');
            let company = selected_carrier_return.data('company');
            let id_carrier = 0;
            let sender_id = jQuery('#senderSelect').val();
            let pickup_number_return = jQuery('.pickup-codSolicitud').text();

            let data = {
                ajax: true,
                action: 'cancelPickup',
                mode_pickup: 'return',
                order_id: jQuery('#id_order_hidden').val(),
                codSolicitud: jQuery('#pickup_return_code_hidden').val(),
                company: company,
                id_carrier: id_carrier,
                sender_id: sender_id,
                pickup_number_return: pickup_number_return
            };

            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500) {
                        errors += '<li>' + xhr.responseJSON.mensajeRetorno + '</li>';
                    } else {
                        // Hacemos lista de errores
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }
                    errors += '</ul>';

                    jQuery('#success_register_return').addClass('hidden-block');
                    jQuery('#error_register_return strong').html(errors);
                    jQuery('#error_register_return').removeClass('hidden-block');
                    jQuery('#processingCancelReturnPickupButtonMsg').addClass('hidden-block');
                    jQuery('#returnPickupCancelButtonMsg').removeClass('hidden-block');
                },
                success: function (parsed_data) {
                     if (parsed_data.codigoRetorno == '0') {
                        jQuery('#success_register_return strong').html(parsed_data.mensajeRetorno);
                        jQuery('#success_register_return').removeClass('hidden-block');
                        jQuery('#error_register_return').addClass('hidden-block');

                        jQuery('#pickup_return_code_hidden').val('');

                        jQuery('#save-return-pickup-container').removeClass('hidden-block');
                        jQuery('#data-return-pickup-container').addClass('hidden-block');
                    } else {
                        jQuery('#error_register_return strong').html(parsed_data.mensajeRetorno);
                        jQuery('#error_register_return').removeClass('hidden-block');
                        jQuery('#success_register_return').addClass('hidden-block');
                    }
                    jQuery('#processingCancelReturnPickupButtonMsg').addClass('hidden-block');
                    jQuery('#returnPickupCancelButtonMsg').removeClass('hidden-block');;
                },
            });
            event.preventDefault();
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                                 DEVOLUCION DE ENVIO                                  //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#generateReturnButton').on('click', function (event) {
            let selected_carrier = jQuery('#input_select_carrier_return').find('option:selected');
            let company = selected_carrier.data('company');

            let container = jQuery('#containerBultoReturn_1');
            let weightField = jQuery('#packageWeightReturn_1');
            let amountField = jQuery('#packageAmountReturn_1');
            
            if (company == 'Correos' || company == 'CEX') {
            
                if (weightField.val() == '' || (company == 'Correos' && amountField.val() == '')) {
                    weightField.addClass('error');
                    amountField.addClass('error');
            
                    // Desplazarse hacia el campo de peso y luego hacer foco
                    jQuery('html, body').animate({
                        scrollTop: container.offset().top - 100
                    }, 100, function() {
                        //weightField.focus(); // Hacer foco después de que el desplazamiento ha terminado
                    });
                } else {
                    generateReturn();
                    jQuery('#ImprimirCN23Button2')[company == 'Correos' ? 'removeClass' : 'addClass']('hidden-block');
                }
            }
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                         CANCELAR RECOGIDA  //  DEVOLUCIONES                          //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#cancelReturnButton').on('click', function (event) {
            jQuery('#processingCancelReturnButtonMsg').removeClass('hidden-block');
            jQuery('#cancelReturnButtonMsg').addClass('hidden-block');

            let selected_carrier = jQuery('#input_select_carrier_return').find('option:selected');
            let company = selected_carrier.data('company');

            let pickup_number_return = jQuery('#pickup_return_code_hidden').val();
            
            if (company == 'CEX' || company == 'Correos' && (pickup_number_return == '' || !pickup_number_return)) {
                let id_order = jQuery('#id_order_hidden').val();
                let lang = jQuery('#customer_country').val();
                let id_sender = jQuery('#senderSelect').val();

                if (company == 'Correos') {
                    jQuery('.customs-correos-container-return').removeClass('hidden-block');
                } else {
                    jQuery('.customs-correos-container-return').addClass('hidden-block');
                }

                let data = {
                    ajax: true,
                    action: 'cancelReturn',
                    id_order: id_order,
                    company: company,
                    lang: lang,
                    expedition_number: '',
                    id_sender: id_sender,
                    pickup_number_return: pickup_number_return,
                };
                let rand = 'rand=' + new Date().getTime();
                let ajaxtrue = '&ajax=true';

                jQuery.ajax({
                    url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
                    type: 'POST',
                    data: data,
                    cache: false,
                    processData: true,
                    error: function(xhr, status, error) {
                        let errors = '<ul class="mb-0">';

                        if (xhr.status == 500) {
                            errors += '<li>' + xhr.responseJSON[0].mensajeRetorno + '</li>';
                        } else {
                            // Hacemos lista de errores
                            xhr.responseJSON.forEach((error) => {
                                errors += '<li>' + error.mensajeRetorno + '</li>';
                            });
                        }
                        errors += '</ul>';

                        jQuery('#success_register_return').addClass('hidden-block');
                        jQuery('#error_register_return strong').html(errors);
                        jQuery('#error_register_return').removeClass('hidden-block');
                        jQuery('#processingCancelReturnButtonMsg').addClass('hidden-block');
                        jQuery('#cancelReturnButtonMsg').removeClass('hidden-block');
                    },
                    success: function (parsed_data) {
                        if (parsed_data.codigoRetorno == '0') {
                            jQuery('#success_register_return strong').html(parsed_data.mensajeRetorno);
                            jQuery('#success_register_return').removeClass('hidden-block');
                            jQuery('#error_register_return').addClass('hidden-block');

                            jQuery('#generate-return-container').removeClass('hidden-block');
                            jQuery('#cancel-return-container').addClass('hidden-block');
                            jQuery('.container-bultos-return').removeClass('hidden-block');
                            jQuery('#return-done-info').addClass('hidden-block');
                            jQuery('#save-return-pickup-container').addClass('hidden-block');

                            if (!require_customs_doc) {
                                jQuery('#customs_correos_container_return').addClass('hidden-block');
                            }

                            if (company !== 'CEX') {
                                jQuery('#save-return-pickup-container').addClass('hidden-block');
                            } else if(company == 'CEX') {
                                jQuery('#save-return-pickup-container').removeClass('hidden-block');
                            }

                            jQuery('#processingCancelReturnButtonMsg').addClass('hidden-block');
                            jQuery('#cancelReturnButtonMsg').removeClass('hidden-block');
                            jQuery('#generateReturnButton').removeClass('hidden-block');
                            jQuery('#cancelReturnButton').addClass('hidden-block');
                        }
                    }
                });
            } else {
                jQuery('#success_register_return').addClass('hidden-block');
                jQuery('#error_register_return strong').html('La devolución tiene una recogida grabada. Para cancelar la devolución, es necesario cancelar la recogida');
                jQuery('#error_register_return').removeClass('hidden-block');
                jQuery('#processingCancelReturnButtonMsg').addClass('hidden-block');
                jQuery('#cancelReturnButtonMsg').removeClass('hidden-block');
            }

            event.preventDefault();
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                  ENVIAR DOCUMENTACION POR CORREO  //  DEVOLUCIONES                   //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#SendDocumentationByEmail').on('click', function (event) {
            let selected_carrier = jQuery('#input_select_carrier_return').find('option:selected');
            let company = selected_carrier.data('company');
            let sender_id = jQuery('#senderSelect').val();
            let selectedTipoEtiquetaReimpresionReturn = jQuery('#input_tipo_etiqueta_reimpresion_return').val();
            let order_form = getFormData('order_form');

            jQuery('#ProcessingSendDocumentationByEmailButton').removeClass('hidden-block');
            jQuery('#ProcessingMsgSendDocumentationByEmailButton').addClass('hidden-block');

            let data = {
                ajax: true,
                action: 'sendEmail',
                order_id: jQuery('#id_order_hidden').val(),
                sender_id: sender_id,
                pickup_date: jQuery('#pickup_date').val(),
                sender_from_time: jQuery('#sender_from_time').val(),
                sender_address: jQuery('#sender_address').val(),
                sender_city: jQuery('#sender_city').val(),
                company: company,
                customer_email: jQuery('#customer_email').val(),
                customer_cp: jQuery('#customer_cp').val(),
                customer_country: jQuery('#customer_country').val(),
                send_email: true,
                selectedTipoEtiquetaReimpresionReturn: selectedTipoEtiquetaReimpresionReturn,
                return_code_1: jQuery('#hidden_return_code_1').val(),
                return_code_2: jQuery('#hidden_return_code_2').val(),
                return_code_3: jQuery('#hidden_return_code_3').val(),
                return_code_4: jQuery('#hidden_return_code_4').val(),
                return_code_5: jQuery('#hidden_return_code_5').val(),
                return_code_6: jQuery('#hidden_return_code_6').val(),
                return_code_7: jQuery('#hidden_return_code_7').val(),
                return_code_8: jQuery('#hidden_return_code_8').val(),
                return_code_9: jQuery('#hidden_return_code_9').val(),
                return_code_10: jQuery('#hidden_return_code_10').val(),
                delivery_mode: 'return',
                order_form: order_form
            };

            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500) {
                        errors += '<li>' + xhr.responseJSON[0].mensajeRetorno + '</li>';
                    } else {
                        // Hacemos lista de errores
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }
                    errors += '</ul>';

                    jQuery('#error_register_return strong').html(errors);
                    jQuery('#success_register_return_email').addClass('hidden-block');
                    jQuery('#error_register_return_email').removeClass('hidden-block');
                },
                success: function (parsed_data) {
                    jQuery('#ProcessingSendDocumentationByEmailButton').addClass('hidden-block');
                    jQuery('#ProcessingMsgSendDocumentationByEmailButton').removeClass('hidden-block');

                    if (parsed_data.codigoRetorno == '0' || parsed_data.codigoRetorno == "200") {
                        jQuery('#success_register_return_email strong').html(parsed_data.mensajeRetorno);
                        jQuery('#success_register_return_email').removeClass('hidden-block');
                        jQuery('#error_register_return_email').addClass('hidden-block');
                        return data;
                    } else {
                        jQuery('#error_register_return_email strong').html('Error 22020: ' + parsed_data.mensajeRetorno);
                        jQuery('#success_register_return_email').addClass('hidden-block');
                        jQuery('#error_register_return_email').removeClass('hidden-block');
                    }
                }
            });
        });

        // Comprobamos el tipo seleccionado
        labelsSelectActions(jQuery('#input_tipo_etiqueta_reimpresion').val());

        // Escuchamos cambios de tipo
        jQuery('#input_tipo_etiqueta_reimpresion').on('change', function () {
            labelsSelectActions(this.value);
        });

        switch (jQuery('#input_tipo_etiqueta_reimpresion_return').val()) {
            case '0':
                jQuery('#input_pos_etiqueta_reimpresion_return').empty();
                jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="1">1</option>');
                jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="2">2</option>');
                jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="3">3</option>');
                jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="4">4</option>');
                jQuery('#input_pos_etiqueta_container_reimpresion_return').show();
                break;
            case '2':
                jQuery('#input_pos_etiqueta_container_reimpresion_return').hide();
                break;
        }

        jQuery('#input_tipo_etiqueta_reimpresion_return').on('change', function () {
            switch (this.value) {
                case '0':
                    jQuery('#input_pos_etiqueta_reimpresion_return').empty();
                    jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="1">1</option>');
                    jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="2">2</option>');
                    jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="3">3</option>');
                    jQuery('#input_pos_etiqueta_reimpresion_return').append('<option value="4">4</option>');
                    jQuery('#input_pos_etiqueta_container_reimpresion_return').show();
                    break;
                case '2':
                    jQuery('#input_pos_etiqueta_container_reimpresion_return').hide();
                    break;
                default:
                    break;
            }
        });

        //--------------------------------------------------------------------------------------//
        //                                                                                      //
        //                        IMPRIMIR ETIQUETAS   //   DEVOLUCIONES                        //
        //                                                                                      //
        //--------------------------------------------------------------------------------------//

        jQuery('#ReimprimirEtiquetasDevolucionButton').on('click', function (event) {
            let order_id = jQuery('#id_order_hidden').val();
            let selected_carrier = jQuery('#input_select_carrier_return').find('option:selected');
            let company = selected_carrier.data('company');
            let selectedTipoEtiquetaReimpresionReturn = jQuery('#input_tipo_etiqueta_reimpresion_return').val();
            let selectedPosicionEtiquetaReimpresionReturn = jQuery('#input_pos_etiqueta_reimpresion_return').val();
            let sender_id = jQuery('#senderSelect').val();

            // let exp_number = jQuery('#order_exp_number_hidden').val();

            jQuery('#ProcessingMsgEtiquetasDevolucionButton').addClass('hidden-block');
            jQuery('#ProcessingReimprimirEtiquetasDevolucionButton').removeClass('hidden-block');

            let pickupDateRegister = jQuery('#return_pickup_date').val();
            let pickupFromRegister = jQuery('#return_sender_from_time').val();
            let pickupToRegister   = jQuery('#return_sender_to_time').val();


            let data = {
                ajax: true,
                token: static_token,
                action: 'printLabelReturn',
                order_id: order_id,
                sender_id: sender_id,
                selectedTipoEtiquetaReimpresion: selectedTipoEtiquetaReimpresionReturn,
                selectedPosicionEtiquetaReimpresion: selectedPosicionEtiquetaReimpresionReturn,
                company: company,
                delivery_mode: 'return',
                pickupDateRegister: pickupDateRegister,
                pickupFromRegister: pickupFromRegister,
                pickupToRegister: pickupToRegister
            };
            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {
                    let errors = '<ul class="mb-0">';

                    if (xhr.status == 500) {
                        errors += '<li>' + xhr.responseJSON[0].mensajeRetorno + '</li>';
                    } else {
                        // Hacemos lista de errores
                        xhr.responseJSON.forEach((error) => {
                            errors += '<li>' + error.mensajeRetorno + '</li>';
                        });
                    }
                    errors += '</ul>';

                    jQuery('#success_register_return').addClass('hidden-block');
                    jQuery('#error_register_return strong').html(errors);
                    jQuery('#error_register_return').removeClass('hidden-block');
                    jQuery('#ProcessingMsgEtiquetasDevolucionButton').removeClass('hidden-block');
                    jQuery('#ProcessingReimprimirEtiquetasDevolucionButton').addClass('hidden-block');
                },
                success: function (parsed_data) {
                    if (parsed_data.codigoRetorno == '403' || parsed_data.status_code == '404') {
                        jQuery('#error_register_return').removeClass('hidden-block');
                        jQuery('#error_register_return strong').html(parsed_data.mensajeRetorno);
                    } else {

                        fetch(downloadLabelUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                filename: parsed_data.filePath,
                                ajax: 1
                            }),
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Error al obtener el PDF');
                            }
                            return response.blob();
                        })
                        .then(blob => {
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = parsed_data.filePath[0].split('/').pop();
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            window.URL.revokeObjectURL(url);
                        })
                        .catch(error => {
                            console.error('Error al descargar el PDF:', error);
                            alert('Error al descargar el PDF: ' + error.message);
                        });
                        
                        //Borra archivos temporales
                        setTimeout(function () {
                            jQuery.ajax({
                                url: AdminOrderURLTemp + rand + ajaxtrue,
                                type: 'POST',
                                data: {
                                    ajax: true,
                                    token: static_token,
                                    action: 'deleteFiles',
                                },
                                cache: false,
                                processData: true,
                            });
                        }, 5000);

                    }
                    jQuery('#ProcessingMsgEtiquetasDevolucionButton').removeClass('hidden-block');
                    jQuery('#ProcessingReimprimirEtiquetasDevolucionButton').addClass('hidden-block');
                },
            });
            event.preventDefault();
        });

        // //--------------------------------------------------------------------------------------//
        // //                                                                                      //
        // //                          GENERAR DOC ADUANERA DEVOLUCIONES                           //
        // //                                                                                      //
        // //--------------------------------------------------------------------------------------//

        // jQuery('.PrintGestionAduaneraLabels2').on('click', function (event) {
        //     let exp_number = jQuery('#id_order_hidden').val();
        //     let sender_name = jQuery('#sender_name').val();
        //     let sender_country = jQuery('#sender_country').val();

        //     jQuery('#ProcessingImprimirCN23Button2').removeClass('hidden-block');
        //     jQuery('#ProcessingMsgImprimirCN23Button2').addClass('hidden-block');

        //     let data = {
        //         ajax: true,
        //         token: static_token,
        //         action: 'getCustomsDoc',
        //         type: 'return',
        //         exp_number: exp_number,
        //         sender_name: sender_name,
        //         sender_country: sender_country,
        //         optionButton: event.target.id,
        //     };
        //     let rand = 'rand=' + new Date().getTime();
        //     let ajaxtrue = '&ajax=true';

        //     jQuery.ajax({
        //         url: AdminOrderURLTemp + rand + ajaxtrue,
        //         type: 'POST',
        //         data: data,
        //         cache: false,
        //         processData: true,
        //         success: function (data) {
        //             let parsed_data = JSON.parse(data);
        //             let files = parsed_data['files'];
        //             let errors = parsed_data['errors'];

        //             if (files.length > 0) {
        //                 let count = 0;
        //                 files.forEach(function (item) {
        //                     downloadURL(co_path_to_module + '/descarga_etiqueta.php?filename=' + item + '&path=pdftmp', count);
        //                 });

        //                 //Borra archivos temporales
        //                 let data = {
        //                     ajax: true,
        //                     token: static_token,
        //                     action: 'deleteFiles',
        //                 };

        //                 setTimeout(function () {
        //                     jQuery.ajax({
        //                         url: AdminOrderURLTemp + rand + ajaxtrue,
        //                         type: 'POST',
        //                         data: data,
        //                         cache: false,
        //                         processData: true,
        //                     });
        //                 }, 5000);
        //             }

        //             if (errors.length > 0) {
        //                 let error_msg = '';
        //                 errors.forEach(function (item) {
        //                     error_msg = error_msg + item.error_msg + '<br>';
        //                 });
        //                 jQuery('#success_register_return').addClass('hidden-block');
        //                 jQuery('#error_register_return strong').html(error_msg);
        //                 jQuery('#error_register_return').removeClass('hidden-block');
        //             }

        //             jQuery('#ProcessingImprimirCN23Button2').addClass('hidden-block');
        //             jQuery('#ProcessingMsgImprimirCN23Button2').removeClass('hidden-block');
        //         },
        //     });
        //     event.preventDefault();
        // });

        /* FUNCIONALIDAD SENDERS */
        jQuery('#senderSelect').on('change', function (e) {
            let sender_id = jQuery(this).val();

            let data = {
                ajax: true,
                token: static_token,
                action: 'getSenderById',
                sender_id: sender_id,
            };
            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminOrderURLTemp + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                success: function (data) {
                    let parsed_data = JSON.parse(data);
                    jQuery('#sender_name').val(parsed_data['sender_name']);
                    jQuery('#sender_contact').val(parsed_data['sender_contact']);
                    jQuery('#sender_address').val(parsed_data['sender_address']);
                    jQuery('#sender_city').val(parsed_data['sender_city']);
                    jQuery('#sender_cp').val(parsed_data['sender_cp']);
                    jQuery('#sender_phone').val(parsed_data['sender_phone']);
                    jQuery('#sender_email').val(parsed_data['sender_email']);
                    jQuery('#sender_nif_cif').val(parsed_data['sender_nif_cif']);
                    jQuery('#sender_from_time').val(parsed_data['sender_from_time']);
                    jQuery('#sender_to_time').val(parsed_data['sender_to_time']);
                    jQuery('#sender_country').val(parsed_data['sender_iso_code_pais']);
                    jQuery('#correos_code').val(parsed_data['correos_code']);
                    jQuery('#cex_code').val(parsed_data['cex_code']);

                    manageCodeAT();

                    // Comprobamos compativiliad con producto seleccionado
                    let carrierSelected = jQuery('#input_select_carrier').find('option:selected');

                    if (carrierSelected.data('company') == 'Correos' && parsed_data['correos_code'] != 0) {
                        jQuery('#client_code').val(parsed_data['correos_code']);
                    } else if (carrierSelected.data('company') == 'CEX' && parsed_data['cex_code'] != 0) {
                        jQuery('#client_code').val(parsed_data['cex_code']);
                    } else {
                        jQuery('#client_code').val('');
                        senderErrorModal();
                    }
                },
            });
        });

        /* FUNCIONALIDAD CAMBIAR CARRIER */
        jQuery('#input_select_carrier').on('change', function (e) {
            let selected = jQuery(this).find('option:selected');
            let company = selected.data('company');
            let carrier_value = selected.val();
            let carrier_type = selected.data('carrier_type');
            let max_packages = selected.data('max_packages');
            let available_carriers_default_dimensions;

            // funcionalidad dimensiones por defecto para los siguiente transportistas.
            available_carriers_default_dimensions = ['S0179', 'S0176', 'S0178', '18'];

            let containerBultoInfo = document.querySelectorAll('.container-bulto-info');
            for (let info of containerBultoInfo) {
                let element = info;
                if (available_carriers_default_dimensions.includes(carrier_value)) {

                    // Comprobamos si el campo está vacío
                    if(element.querySelector('input[name^="packageLarge"]').value === '' &&
                       element.querySelector('input[name^="packageWidth"]').value === '' &&
                       element.querySelector('input[name^="packageHeight"]').value === '') {
                        // Asignamos los valores por defecto
                        element.querySelector('input[name^="packageLarge"]').value = large_by_default;
                        element.querySelector('input[name^="packageWidth"]').value = width_by_default;
                        element.querySelector('input[name^="packageHeight"]').value = height_by_default;
                    }

                } 
                
                // else {
                //     element.querySelector('input[name^="packageLarge"]').value = '';
                //     element.querySelector('input[name^="packageWidth"]').value = '';
                //     element.querySelector('input[name^="packageHeight"]').value = '';
                // }
            }

            // client_code según remitente
            let client_code = '';
            if (company == 'Correos' && jQuery('#correos_code').val() != 0) {
                client_code = jQuery('#correos_code').val();
            } else if (company == 'CEX' && jQuery('#cex_code').val() != 0) {
                client_code = jQuery('#cex_code').val();
            } else {
                // El remitente no tiene contrato asociado
                senderErrorModal();
            }

            jQuery('#client_code').val(client_code);

            if (jQuery('#correos-num-parcels').val() >= max_packages) {
                jQuery('.alert-max-packages').removeClass('hidden-block');
                jQuery('#all_packages_equal').prop('disabled', true);
                jQuery('#all_packages_equal').prop('checked', false);
                jQuery('#correos-num-parcels').prop('disabled', true);
                
                jQuery('.container-bulto').each(function () {
                    if (jQuery(this)[0].id != 'containerBulto_1') {
                        jQuery('input', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', true);
                        });
                        jQuery('textarea', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', true);
                        });
                        jQuery('select', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', true);
                        });
                        jQuery('.card', this).addClass('package-off');
                    }
                });
            } else {
                jQuery('.alert-max-packages').addClass('hidden-block');
                jQuery('#all_packages_equal').prop('disabled', false);
                jQuery('#all_packages_equal').prop('checked', false);
                jQuery('#correos-num-parcels').prop('disabled', false);

                jQuery('.container-bulto').each(function () {
                    if (jQuery(this)[0].id != 'containerBulto_1') {
                        jQuery('input', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', false);
                        });
                        jQuery('textarea', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', false);
                        });
                        jQuery('select', jQuery(this)).each(function () {
                            jQuery(this).prop('disabled', false);
                        });
                        jQuery('.card', this).removeClass('package-off');
                    }
                });
            }

            switch (company) {
                case 'Correos':
                    switch (carrier_type) {
                        case 'office':
                            jQuery('.office-container').removeClass('hidden-block');
                            jQuery('.citypaq-container').addClass('hidden-block');
                            jQuery('.pudocex-container').addClass('hidden-block');
                            break;
                        case 'citypaq':
                            jQuery('.office-container').addClass('hidden-block');
                            jQuery('.citypaq-container').removeClass('hidden-block');
                            jQuery('.pudocex-container').addClass('hidden-block');
                            break;
                        case 'homedelivery':
                        case 'international':
                            jQuery('.office-container').addClass('hidden-block');
                            jQuery('.citypaq-container').addClass('hidden-block');
                            jQuery('.pudocex-container').addClass('hidden-block');
                            break;
                    }

                    setCorreosRangeDate('pickup_date');

                    if (require_customs_doc) {
                        jQuery('.customs-correos-container').removeClass('hidden-block');
                        jQuery('#customs-labels-container').removeClass('hidden-block');
                    }

                    if (jQuery('#correos-num-parcels').val() > 1 && company != 'CEX') {
                        jQuery('#partial_delivery_container').removeClass('hidden-block');
                    } else {
                        jQuery('#partial_delivery_container').addClass('hidden-block');
                    }

                    if (jQuery('#contrareembolsoCheckbox').is(':checked')) {
                        jQuery('#cash_on_delivery_value_container').removeClass('hidden-block');
                        jQuery('#bank_acc_number_container').removeClass('hidden-block');
                    } else {
                        jQuery('#cash_on_delivery_value_container').addClass('hidden-block');
                        jQuery('#bank_acc_number_container').addClass('hidden-block');
                    }

                    break;
                case 'CEX':

                    switch (carrier_type) {

                        case 'office':
                            jQuery('.office-container').removeClass('hidden-block');
                            jQuery('.citypaq-container').addClass('hidden-block');
                            jQuery('.pudocex-container').addClass('hidden-block');
                            break;
                        case 'pudocex':
                            jQuery('.office-container').addClass('hidden-block');
                            jQuery('.citypaq-container').addClass('hidden-block');
                            jQuery('.pudocex-container').removeClass('hidden-block');
                            break;
                        default:
                            jQuery('.office-container').addClass('hidden-block');
                            jQuery('.citypaq-container').addClass('hidden-block');
                            jQuery('.pudocex-container').addClass('hidden-block');
                            break;
                    }

                    // if (carrier_type == 'office') {
                    //     jQuery('.office-container').removeClass('hidden-block');
                    //     jQuery('.citypaq-container').addClass('hidden-block');
                    // } else {
                    //     jQuery('.office-container').addClass('hidden-block');
                    //     jQuery('.citypaq-container').addClass('hidden-block');
                    // }

                    jQuery('.alert-more-5-labels').addClass('hidden-block');
                    jQuery('#inputCheckPrintLabel').prop('disabled', false);

                    setCEXRangeDate('pickup_date');

                    jQuery('.customs-correos-container').addClass('hidden-block');
                    jQuery('#customs-labels-container').addClass('hidden-block');

                    jQuery('#partial_delivery_container').addClass('hidden-block');

                    if (jQuery('#contrareembolsoCheckbox').is(':checked')) {
                        jQuery('#cash_on_delivery_value_container').removeClass('hidden-block');
                        jQuery('#bank_acc_number_container').addClass('hidden-block');
                    } else {
                        jQuery('#cash_on_delivery_value_container').addClass('hidden-block');
                        jQuery('#bank_acc_number_container').addClass('hidden-block');
                    }
                    break;
            }

            manageCodeAT();
            manageDeliverySaturday(company);
        });

        /* MAPAS OFICINA Y CITYPAQ */
        let mapOffice;
        let mapCityPaq;

        // comprobamos si tenemos google
        if (typeof google !== 'undefined') {
            mapOffice = new google.maps.Map(document.getElementById('mapOffice'), {
                center: { lat: 40.234013044698884, lng: -3.768710630003362 },
                zoom: 13,
            });

            mapCityPaq = new google.maps.Map(document.getElementById('mapCityPaq'), {
                center: { lat: 40.234013044698884, lng: -3.768710630003362 },
                zoom: 13,
            });
        }

        jQuery.validator.addMethod('validate_nif_cif_nie', function (value) {
            let result;

            if (jQuery('#customer_dni').val() == '') {
                return true;
            } else {
                result = validate_nif_cif_nie(value);
                return result.valid;
            }
        });

        jQuery.validator.addMethod(
            'validate_acc_iban',
            function (value) {
                if (value.substring(0, 4) === '****') {
                    return true;
                } else {
                    return validate_acc_iban(value);
                }
            },
            wrongACCAndIBAN
        ); /* Retornamos el literal traducible del settings-user-configuration.tpl */

        // Validación select de recogida y recogida de devolución
        // jQuery('#pickupButtonMsg').on('click', function () {
        //     if (!jQuery('#package_type').val()) {
        //         jQuery('#package_type').addClass('error');
        //     }
        // });

        // jQuery('#returnPickupButtonMsg').on('click', function () {
        //     if (!jQuery('#return_package_type').val()) {
        //         jQuery('#return_package_type').addClass('error');
        //     }
        // });

        /**
         * Tabs de documentación aduanera
         */
        let co_cloneNumber = 1;

        let customsTabsElement = jQuery('.tabs_customs_doc');

        let addingDesc = true;
        let addingTarriffCode = false;

        // Encuentra dentro de la lista hija ul, el li con el class active
        if (customsTabsElement.length) {
            let activeTabElement = customsTabsElement.find('ul li a.active');
            // si el elemento tiene el class customs_desc_tab
            if (activeTabElement.hasClass('customs_desc')) {
                addingDesc = true;
                addingTarriffCode = false;
            } else if (activeTabElement.hasClass('customs_code')) {
                addingDesc = false;
                addingTarriffCode = true;
            }
        }

        let type = '_shipping';
        let activeTab = '';

        jQuery('#customs_correos_container_shipping').on('mouseover', function (event) {
            type = '_shipping';
            co_DescriptionCounter[co_cloneNumber] = co_DescriptionCounter_shipping;
        });
        jQuery('#customs_correos_container_return').on('mouseover', function (event) {
            type = '_return';
            co_DescriptionCounter[co_cloneNumber] = co_DescriptionCounter_return;
        });

        activeTab = getActiveTab(co_cloneNumber, type);

        if (activeTab == 'desc_tab') {
            showCustomsDesc(co_cloneNumber, '_shipping');
            showCustomsDesc(co_cloneNumber, '_return');
        } else if (activeTab == 'code_tab') {
            showCustomsCode(co_cloneNumber, '_shipping');
            showCustomsCode(co_cloneNumber, '_return');
        }

        jQuery('#customs_correos_container_shipping .nav-link, #customs_correos_container_return .nav-link').on('click', function (event) {
            event.preventDefault();
            co_cloneNumber = jQuery(this).attr('data-number');
            jQuery(this).addClass('active');

            if (jQuery(this).attr('data-type') == 'customs_desc') {
                addingDesc = true;
                addingTarriffCode = false;
                showCustomsDesc(co_cloneNumber, type);
                setCustomsDescActive(co_cloneNumber, type);
                jQuery('#customs_correos_container' + type + ' #DescriptionRadioDesc_' + co_cloneNumber).val(1);
                jQuery('#customs_correos_container' + type + ' #DescriptionRadioTariff_' + co_cloneNumber).val(0);
            } else if (jQuery(this).attr('data-type') == 'customs_code') {
                addingDesc = false;
                addingTarriffCode = true;
                showCustomsCode(co_cloneNumber, type);
                setCustomsCodeActive(co_cloneNumber, type);
                jQuery('#customs_correos_container' + type + ' #DescriptionRadioTariff_' + co_cloneNumber).val(1);
                jQuery('#customs_correos_container' + type + ' #DescriptionRadioDesc_' + co_cloneNumber).val(0);
            }
        });

        let co_AddedDescription;
        let co_DescriptionCounter = {};
        let co_DescriptionCounter_shipping = 1;
        let co_DescriptionCounter_return = 1;
        co_DescriptionCounter[co_cloneNumber] = 1;

        jQuery('#customs_correos_container_shipping .add_description, #customs_correos_container_return .add_description').on('click', function (event) {
            event.preventDefault();
            co_cloneNumber = jQuery(this).attr('data-number');
            co_AddedDescription = jQuery('#customs_correos_container' + type + ' #added_customs_description_' + co_cloneNumber);

            let customsCode = jQuery('#customs_correos_container' + type + ' #packageCustomDesc_' + co_cloneNumber).val();
            let customsDesc = document.querySelector(`#packageCustomDesc_${co_cloneNumber} option:checked`).text;

            let TariffCodeElement = jQuery('#customs_correos_container' + type + ' #packageTariffCode_' + co_cloneNumber);
            let TariffDescElement = jQuery('#customs_correos_container' + type + ' #packageTariffDesc_' + co_cloneNumber);

            let AmountElement = jQuery('#customs_correos_container' + type + ' #packageAmount_' + co_cloneNumber);
            let WeightElement = jQuery('#customs_correos_container' + type + ' #packageWeightDesc_' + co_cloneNumber);
            let UnitsElement  = jQuery('#customs_correos_container' + type + ' #packageUnits_' + co_cloneNumber);
            let CountryOrigyn = jQuery('#customs_correos_container' + type + ' #CountryOrigyn_' + co_cloneNumber);

            // Comprobamos que tab está activo
            let customsDescActiveTab = getActiveTab(co_cloneNumber, type);

            let Amount = AmountElement.val();
            let Weight = WeightElement.val();
            let Units = UnitsElement.val();
            let Country = CountryOrigyn.val();

            let TariffCode = TariffCodeElement.val();  
            let TariffDesc = TariffDescElement.val();
            
            // Inicializamos array para los errores
            let errors = [];

            if (Amount == '')
                errors.push(AmountElement.addClass('error'));
            
            if (Weight == '')
                errors.push(WeightElement.addClass('error'));
            
            if (Units == '')
                errors.push(UnitsElement.addClass('error'));

            if (customsDescActiveTab == "code_tab" && TariffCode == '')
                errors.push(TariffCodeElement.addClass('error'));
            
            if (customsDescActiveTab == "code_tab" && TariffDesc == '')
                errors.push(TariffDescElement.addClass('error'));

            // Si hay errores, no dejamos continuar
            if (errors.length) {
                console.log(errors);
                return;
            }else{
                AmountElement.removeClass('error');
                WeightElement.removeClass('error');
                UnitsElement.removeClass('error');

                TariffCodeElement.removeClass('error');
                TariffDescElement.removeClass('error');
            }

            if (co_DescriptionCounter[co_cloneNumber] <= 5) {

                // Verificar si estamos agregando una descripción o un código arancelario
                if (addingDesc) {

                    let customsString = customsCode + ' • ' + customsDesc + ' • ' + Amount + ' €' + ' • ' + Weight + ' Kg' + ' • ' + Units + ' Unid.';

                    if(Country) {
                        customsString += ' • ' + Country;
                    }

                    co_AddedDescription.append(
                        "<input class='chip col-sm-12' disabled id='customs_desc" +
                            type +
                            '_' +
                            co_cloneNumber +
                            '_' +
                            (co_DescriptionCounter[co_cloneNumber]) +  // Usar el contador adecuado
                            "' name='customs_desc_" + // Nuevo formato para el name
                            co_cloneNumber +
                            '_' +
                            (co_DescriptionCounter[co_cloneNumber]) + // Usamos el número de clon y contador para mayor unicidad
                            "' value='" + customsString + "' />"

                    );
                } else if (addingTarriffCode) {

                    let customsString = TariffCode + ' • ' + TariffDesc + ' • ' + Amount + ' €' + ' • ' + Weight + ' Kg' + ' • ' + Units + ' Unid.';

                    if(Country) {
                        customsString += ' • ' + Country;
                    }

                    co_AddedDescription.append(
                        "<input class='chip col-sm-12' disabled id='customs_desc" +
                            type +
                            '_' +
                            co_cloneNumber +
                            '_' +
                            (co_DescriptionCounter[co_cloneNumber]) +  // Usar el contador adecuado
                            "' name='customs_desc_" + // Nuevo formato para el name
                            co_cloneNumber +
                            '_' +
                            (co_DescriptionCounter[co_cloneNumber]) + // Usamos el número de clon y contador para mayor unicidad
                            "' value='" + customsString + "' />"
                    );
                }

                // Verificar si el número de descripciones es menor o igual a 5
                if (co_DescriptionCounter[co_cloneNumber] <= 5) {
                    // Habilitar los botones
                    jQuery('#customs_correos_container' + type + ' #add_description_' + co_cloneNumber).prop('disabled', false);
                    jQuery('#customs_correos_container' + type + ' #del_description_' + co_cloneNumber).prop('disabled', false);
                } else {
                    // Deshabilitar los botones si el contador es mayor a 5
                    jQuery('#customs_correos_container' + type + ' #add_description_' + co_cloneNumber).prop('disabled', true);
                    jQuery('#customs_correos_container' + type + ' #del_description_' + co_cloneNumber).prop('disabled', true);
                }

                // Incrementar el contador de descripciones después de agregar la descripción
                co_DescriptionCounter[co_cloneNumber]++;

                // Actualizar los contadores según el tipo
                if (type == '_shipping') {
                    co_DescriptionCounter_shipping++;
                } else if (type == '_return') {
                    co_DescriptionCounter_return++;
                }
            }

            // Limpiar los valores de los campos relacionados
            AmountElement.val('');
            WeightElement.val('');
            UnitsElement.val('');
        });

        jQuery('#customs_correos_container_shipping .del_description, #customs_correos_container_return .del_description').on('click', function (event) {
            event.preventDefault();
            
            // Primero actualizamos co_cloneNumber
            co_cloneNumber = jQuery(this).attr('data-number'); 
            
            if (co_DescriptionCounter[co_cloneNumber] < 1) {
                return;
            }
        
            // Decrementamos el contador
            co_DescriptionCounter[co_cloneNumber]--;
        
            // Decrementar el contador correspondiente
            if (type == '_shipping') {
                co_DescriptionCounter_shipping--;
            } else if (type == '_return') {
                co_DescriptionCounter_return--;
            }
        
            // Aquí se está generando correctamente la ID para eliminar la descripción
            jQuery('#customs_correos_container' + type + ' #customs_desc' + type + '_' + co_cloneNumber + '_' + co_DescriptionCounter[co_cloneNumber]).remove();
            jQuery('#customs_correos_container' + type + ' #customs_tariff' + type + '_' + co_cloneNumber + '_' + co_DescriptionCounter[co_cloneNumber]).remove();
        
            // Lógica para habilitar/deshabilitar los botones
            if (co_DescriptionCounter[co_cloneNumber] == 0) {
                jQuery('#customs_correos_container' + type + ' #add_description_' + co_cloneNumber).prop('disabled', false);
                jQuery('#customs_correos_container' + type + ' #del_description_' + co_cloneNumber).prop('disabled', true);
            } else if (co_DescriptionCounter[co_cloneNumber] < 5) {
                jQuery('#customs_correos_container' + type + ' #add_description_' + co_cloneNumber).prop('disabled', false);
                jQuery('#customs_correos_container' + type + ' #del_description_' + co_cloneNumber).prop('disabled', false);
            }
        });

        /////////////////////////////////////////////////////////////////////////////////////////
        ///////////////////////////////        LIMPIA EL +34                  ///////////////////
        /////////////////////////////////////////////////////////////////////////////////////////
        const phoneField = jQuery('#customer_phone').val();

        if(phoneField) {
            let newPhoneField = phoneField.replace(/0034|0034\s|\+34|\+34\s/g, '').trim();
            jQuery('#customer_phone').val(newPhoneField);
        }


        // Copiar contenido citypack u oficina
        jQuery('#copyCityPaqContent').on('click', function () {
            getCityPaqContent();
        });

        jQuery('#copyOfficeContent').on('click', function () {
            getOfficeContent();
        });

        /////////////////////////////////////////////////////////////////////////////////////////
        ///////////////////////////////        FUNCIONES                  ///////////////////////
        /////////////////////////////////////////////////////////////////////////////////////////

        function getCityPaqContent () {
            let cityPaqAddress = jQuery('#citypaq_address').val();
            let cityPaqCity = jQuery('#citypaq_city').val();
            let cityPaqCp = jQuery('#citypaq_cp').val();

            let combinedText = co_address + cityPaqAddress + '\n' + co_city + cityPaqCity + '\n' + co_cp + cityPaqCp;
            let tempTextArea = document.createElement("textarea");

            tempTextArea.value = combinedText;
            document.body.appendChild(tempTextArea);

            // Seleccionar y copiar el contenido del textarea
            tempTextArea.select();
            document.execCommand("copy");
            tempTextArea.remove();

            showNotification('#copyCityPaqContent');
        }

        function getOfficeContent () {
            let officeAddress = jQuery('#office_address').val();
            let officePaqCity = jQuery('#office_city').val();
            let officePaqCp = jQuery('#office_cp').val();

            let combinedText = co_address + officeAddress + '\n' + co_city + officePaqCity + '\n' + co_cp + officePaqCp;
            let tempTextArea = document.createElement("textarea");

            tempTextArea.value = combinedText;
            document.body.appendChild(tempTextArea);

            // Seleccionar y copiar el contenido del textarea
            tempTextArea.select();
            document.execCommand("copy");
            tempTextArea.remove();

            showNotification('#copyOfficeContent');
        }

        function showNotification(buttonSelector) {
            // Crear el cuadro de notificación
            let notification = jQuery('#contentCopied');
            let button = jQuery(buttonSelector);
            button.offset();

            notification.removeClass('hidden-block').css({
                'position': 'absolute',
                'top': '8rem',
                'left': '30rem', // Posicionar a la derecha del botón con un margen de 10px
                'color': '#664d03',
                'background-color': '#fff3cd',
                'border-color': '#d2a63c',
                'padding': '10px',
                'border-radius': '5px',
                'font-size': '14px',
                'z-index': '1000',
                'white-space': 'nowrap',
                'display': 'block',
                'box-shadow': '0px 4px 8px rgba(0, 0, 0, 0.3)',
            });
        
            setTimeout(function () {
                notification.fadeOut(500, function () {
                    notification.addClass('hidden-block');
                    notification.removeAttr('style');
                });
            }, 1500);
        }

        function labelsSelectActions(label_type) {
            let format_selected;

            switch (label_type) {
                case '0': // Adhesiva
                    jQuery('#input_pos_etiqueta_container_reimpresion').show();
                    jQuery('#input_format_etiqueta_container_reimpresion').show();

                    format_selected = jQuery('#input_format_etiqueta_reimpresion').val();
                    
                    if (format_selected == '1') {
                        // 3/A4
                        loadLabelSelectPositions('#input_pos_etiqueta_reimpresion', 3);
                    } else {
                        // Estandar y 4/A4
                        loadLabelSelectPositions('#input_pos_etiqueta_reimpresion', 4);
                    }

                    jQuery('#input_format_etiqueta_reimpresion').on('change', function () {
                        if (this.value == '1') {
                            // 3/A4
                            loadLabelSelectPositions('#input_pos_etiqueta_reimpresion', 3);
                        } else {
                            // Estandar y 4/A4
                            loadLabelSelectPositions('#input_pos_etiqueta_reimpresion', 4);
                        }
                    });

                    break;

                case '1': // Medio Folio
                    loadLabelSelectPositions('#input_pos_etiqueta_reimpresion', 2);

                    jQuery('#input_pos_etiqueta_container_reimpresion').show();

                    break;

                case '2': // Térmica
                    jQuery('#input_pos_etiqueta_container_reimpresion').hide();

                    // Reset input formato
                    jQuery('#input_format_etiqueta_container_reimpresion').hide();
                    jQuery('#input_format_etiqueta_reimpresion').val(0);

                    break;

                default:
                    break;
            }
        }

        // Funcion que nos permite rellenar dinámicamente el select de posiciones de etiquetas
        function loadLabelSelectPositions(element, positions) {
            let select_input = jQuery(element);

            select_input.empty();
            for (let i = 1; i <= positions; i++) {
                select_input.append('<option value="' + i + '">' + i + '</option>');
            }
        }

        // Funciones auxiliares

        /**
         * Selector de Pedido->Nº de envío del apartado Transportista de Prestashop.
         * Para prestashop 1.7.7: #orderShippingTabContent .table td:last
         * Para prestashop 1.7.6: .shipping_number_show
         * @param {*} item nº de envío
         */
        function showTrackingNumberInfo(item) {
            let selector = jQuery('#orderShippingTabContent .table td:last').length ? jQuery('#orderShippingTabContent .table td:last') : jQuery('.shipping_number_show');

            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');

            if (platform == 'ps') {
                if (company == 'Correos') {
                    let correos_link = "<a target='_blank' href='https://www.correos.es/es/es/herramientas/localizador/envios/detalle?tracking-number=" + item.shipping_number + "'>" + item.shipping_number + '</a>';
                    selector.html(correos_link);
                } else if (company == 'CEX') {
                    let cex_link = "<a target='_blank' href='https://s.correosexpress.com/c?n=" + item.shipping_number + "'>" + item.shipping_number + '</a>';
                    selector.html(cex_link);
                }
            }
        }

        function removeTrackingNumberInfo() {
            // Celda según prestashop 1.7.7 o 1.7.6
            let selector = jQuery('#orderShippingTabContent .table td:last').length ? jQuery('#orderShippingTabContent .table td:last') : jQuery('.shipping_number_show');
            selector.html('');
        }

        // Botón seleccionar remitente desde modal
        jQuery('#errorSender-change').on('click', (e) => {
            e.preventDefault();
            jQuery('.errorSender-screen').hide();
            jQuery('#senderSelect').focus();
        });

        function senderErrorModal() {
            // Sender Name
            let error_sender_name = jQuery('.errorSender-text .error_sender_name');
            let optionSenderText = jQuery('#senderSelect option:selected').text();
            error_sender_name.text(optionSenderText);

            // Company Name
            let error_company_name = jQuery('.errorSender-text .error_company_name');
            let optionDataCompany = jQuery('#input_select_carrier option:selected').attr('data-company');
            error_company_name.text(optionDataCompany);

            // Mostramos modal
            jQuery('.errorSender-screen').show();
            const position = jQuery('.errorSender-screen').offset().top - 200;
            jQuery('html, body').animate(
                {
                    scrollTop: position,
                },
                1000
            );
        }

        function changeOrderStatusFromSelector(status) {
            if (status) {
                let selector = jQuery('#update_order_status_action_input');
                let valueToSelect = status;
                let selectionElement = selector.siblings('.select2-container').find('.select2-selection__rendered');

                selector.find('option').removeAttr('selected');
                selector.val(valueToSelect);
                selectionElement.text(selector.find('option:selected').text());
            }
        }

        // COMPROBACION VISUAL DE RECOGIDAS SEGUN CORREOS O CEX

        function setCheckTrue() {
            jQuery('#inputCheckSavePickup').prop('checked', true);
            showContent(true);
        }

        function setCheckFalse() {
            jQuery('#inputCheckSavePickup').prop('checked', false);
            showContent(false);
        }

        function showContent(isChecked) {
            selectedCompany = selectedCompany == '' ? company : selectedCompany;

            selectedCompany == 'Correos' ? inputLabel.removeClass('hidden-block') && inputPackageSize.removeClass('hidden-block') 
            : inputLabel.addClass('hidden-block') && inputPackageSize.addClass('hidden-block');

            if (isChecked) {
                container.removeClass('hidden-block');
            } else {
                container.addClass('hidden-block');
            }
        }

        function checkCorreosOrCEX(selectedCompany) {
            selectedCompany = selectedCompany == '' ? company : selectedCompany;

            let fromTime = jQuery('#sender_from_time').val();
            let toTime = jQuery('#sender_to_time').val();

            if (selectedCompany == 'Correos') {
                setCheckFalse();
            } else if (selectedCompany == 'CEX' && fromTime != toTime) {
                setCheckTrue();
            } else {
                setCheckFalse();
            }
        }

        function handleButtonClick(buttonType, type) {
            let button = jQuery(`#Imprimir${buttonType}Button`);
            let sender_id = jQuery('#senderSelect').val();
            let order_id = jQuery('#id_order_hidden').val();
            let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
            let company = selected_carrier.data('company');

            if (type == 'return') {
                button = jQuery(`#Imprimir${buttonType}ButtonReturn`);
            }

            button.find('.spin').removeClass('hidden-block');
            button.find('.label-message').addClass('hidden-block');

            let data = {
                ajax: true,
                token: static_token,
                action: 'getCustomsDoc',
                order_id: order_id,
                sender_id: sender_id,
                company: company,
                exp_number: jQuery('#order_exp_number_hidden').val(),
                postal_code: jQuery('#order_form input[name="customer_cp"]').val(),
                customer_country: jQuery("#customer_country option:selected").text(),
                customer_iso: jQuery('#customer_country').val(),
                adressed_name: jQuery('#customer_firstname').val() + ' ' + jQuery('#customer_lastname').val(),
                customer_company: jQuery('#customer_company').val(),
                optionButton: `Imprimir${buttonType}Button`,
                type: type
            };

            let rand = 'rand=' + new Date().getTime();
            let ajaxtrue = '&ajax=true';

            jQuery.ajax({
                url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                error: function(xhr, status, error) {

                    // Hacemos lista de errores
                    let errors = '<ul class="mb-0">';
                    xhr.responseJSON.forEach((error) => {
                        errors += '<li>' + error.mensajeRetorno + '</li>';
                    });
                    errors += '</ul>';

                    jQuery('#error_register strong').html(errors);
                    jQuery('#error_register').removeClass('hidden-block');
                    jQuery('#processingPrintLabelButtonMsg').addClass('hidden-block');
                    jQuery('#PrintLabelMessageButton').removeClass('hidden-block');
                },
                success: function (parsed_data) {

                    if (parsed_data.status_code == '404') {
                        jQuery('#error_register').removeClass('hidden-block');
                        jQuery('#error_register strong').html(parsed_data.mensajeRetorno);
                    } else {
                        fetch(downloadLabelUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                filename: parsed_data.filePath,
                                ajax: 1
                            }),
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Error al obtener el PDF');
                            }
                            return response.blob();
                        })
                        .then(blob => {
                            const url = window.URL.createObjectURL(blob);
                            const a = document.createElement('a');
                            a.href = url;
                            a.download = parsed_data.filePath.split('/').pop();
                            document.body.appendChild(a);
                            a.click();
                            a.remove();
                            window.URL.revokeObjectURL(url);
                        })
                        .catch(error => {
                            console.error('Error al descargar el PDF:', error);
                            alert('Error al descargar el PDF: ' + error.message);
                        });
                        
                        //Borra archivos temporales
                        setTimeout(function () {
                            jQuery.ajax({
                                url: AdminOrderURLTemp + rand + ajaxtrue,
                                type: 'POST',
                                data: {
                                    ajax: true,
                                    token: static_token,
                                    action: 'deleteFiles',
                                },
                                cache: false,
                                processData: true,
                            });
                        }, 5000);
                    }

                    button.find('.spin').addClass('hidden-block');
                    button.find('.label-message').removeClass('hidden-block');
                }
            });
        }

        function downloadURL(url, count) {
            let hiddenIFrameID = 'hiddenDownloader' + count++;
            let iframe = document.createElement('iframe');
            iframe.id = hiddenIFrameID;
            iframe.style.display = 'none';
            document.body.appendChild(iframe);
            iframe.src = url;
        }

        /**
         * Detecta que el dato que le pasamos sea un Json válido
         */
        function isValidJson(data) {
            try {
                JSON.parse(data);
                return true;
            } catch (e) {
                return false;
            }
        }   

        function showWrongLabelFormat() {
            promiseModal = new Promise((resolve, reject) => {
                revolvePromise = resolve;
                let confirmationTitle = atention;
                let description = messageWrongLabelFormat;
                jQuery('#myModalTitle').html(confirmationTitle);
                jQuery('#myModalDescription p').html(description);
                jQuery('#myModalCancelButton').html(cancelStr);
                jQuery('#myModalActionButton').hide();

                jQuery('#myModal').modal({
                    backdrop: 'static',
                    keyboard: false,
                });

                jQuery('#myModal').modal('show');
            });

            return promiseModal;
        }

        function setCorreosRangeDate(inputField) {
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(tomorrow.getDate() + 1);

            var month = tomorrow.getMonth() + 1;
            var day = tomorrow.getDate();
            var year = tomorrow.getFullYear();

            if (day < 10) day = '0' + day;
            if (month < 10) month = '0' + month;

            var today_val = year + '-' + month + '-' + day;
            document.getElementById(inputField).setAttribute('min', today_val);
            document.getElementById(inputField).value = year + '-' + month + '-' + day;

            month++;
            if (month > 12) {
                month = 1;
                year++;
            }
            if (month < 10) month = '0' + month;

            var max_val = year + '-' + month + '-' + day;
            document.getElementById(inputField).setAttribute('max', max_val);
        }

        function setCEXRangeDate(inputField) {
            const today = new Date();
            const input = document.getElementById(inputField);

            // Si no existe el elemento, salimos
            if (!input) {
                return;
            }

            let month = today.getMonth() + 1;
            let day = today.getDate();
            let year = today.getFullYear();

            if (day < 10) day = '0' + day;
            if (month < 10) month = '0' + month;

            const today_val = year + '-' + month + '-' + day;
            input.setAttribute('min', today_val);
            input.value = today_val;

            // calcular fecha máxima (un mes después)
            month++;
            if (month > 12) {
                month = 1;
                year++;
            }
            if (month < 10) month = '0' + month;

            const max_val = year + '-' + month + '-' + day;
            input.setAttribute('max', max_val);
        }

    }
});
