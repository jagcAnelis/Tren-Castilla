if (typeof prestashop !== typeof undefined) {
    var static_token = prestashop.static_token;
} else {
    var static_token = 'token';
}

var historic_table;

jQuery(document).ready(function () {
    /* DATATABLE HISTÓRICO DEL ENVÍO */
    historic_table = jQuery('#historic-table').DataTable({
        paging: false,
        info: false,
        searching: false,
        orderable: false,
        columns: [
            { data: 'codEnvio' },
            { data: 'codProducto' },
            { data: 'desTextoResumen', className: 'text-center' },
            { data: 'fecEvento', className: 'text-center' },
            { data: 'horEvento', className: 'text-center' }
        ],
        columnDefs: [
            {
                targets: 2,
                render: function (data, type, full, meta) {
                    // Correos
                    switch (data) {
                        // Correos
                        case 'Prerregistrado':
                            return '<div class="preregistrado">' + data + '</div>';
                        case 'Admitido':
                        case 'En tránsito':
                        case 'En reparto':
                        case 'Alta en la unidad de reparto':
                        case 'Clasificado':
                            return '<div class="en_curso">' + data + '</div>';
                        case 'Admisión anulada':
                            return '<div class="anulado">' + data + '</div>';
                        case 'A disposición del destinatario':
                        case 'Entregado':
                            return '<div class="entregado">' + data + '</div>';
                        case 'No informado':
                            return '<div class="no-informado">' + data + '</div>';
                        // CEX
                        case 'SIN RECEPCION':
                            return '<div class="preregistrado">' + data + '</div>';
                        case 'EN REPARTO':
                        case 'DELEGACION DESTINO':
                        case 'EN ARRASTRE':
                            return '<div class="en_curso">' + data + '</div>';
                        case 'ENTREGADO':
                            return '<div class="entregado">' + data + '</div>';
                        default:
                            return '<div class="intermedio">' + data + '</div>';
                    }
                }
            }
        ],
        order: [
            [3, 'desc'],
            [4, 'desc']
        ]
    });

    setDatatableHistory();
});

var order_logs_table;

jQuery(document).ready(function () {

    jQuery('.clickable-header').on('click', function () {
        const content = jQuery(this).next('.card-content');
        const arrow = jQuery(this).find('.toggle-arrow');

        content.toggleClass('open');
        arrow.toggleClass('open');
    });

    /* DATATABLE LOGS PEDIDOS SGA */
    order_logs_table = jQuery('#order-logs-table').DataTable({
        paging: false,
        info: false,
        searching: false,
        orderable: false,
        columns: [
            { data: 'timestamp' },
            { data: 'action' },
            { data: 'message' },
            {
                data: 'info',
                className: 'text-center',
                render: function (data, type, row) {
                    if (data === null || data === undefined || data === '' || data === 'null') {
                        return '';
                    }

                    // Función para parsear recursivamente
                    const parseRecursive = (value) => {
                        if (typeof value === 'string') {
                            // Intentar parsear el string
                            try {
                                const parsed = JSON.parse(value);
                                return parseRecursive(parsed);
                            } catch (e) {
                                return value; // no es JSON, devolvemos el string
                            }
                        } else if (typeof value === 'object' && value !== null) {
                            // Recorremos objetos/arrays y parseamos recursivamente
                            const result = Array.isArray(value) ? [] : {};
                            for (let k in value) {
                                if (value.hasOwnProperty(k)) {
                                    result[k] = parseRecursive(value[k]);
                                }
                            }
                            return result;
                        }
                        return value; // number, boolean, etc.
                    };

                    let parsed = parseRecursive(data);

                    // Si es objeto o array → formatear bonito
                    if (typeof parsed === 'object') {
                        const formatted = JSON.stringify(parsed, null, 2);
                        return `
                            <pre class="json-message"
                                style="text-align:left; white-space:pre-wrap;
                                        font-family:monospace; background:#f7f7f7;
                                        border-radius:4px; padding:5px; max-height:300px;
                                        overflow:auto; border:1px solid #ddd;">
                ${formatted}
                            </pre>`;
                    }

                    // Texto plano escapado
                    return $('<div>').text(parsed).html();
                }
            }
        ],
        columnDefs: [],
        order: []
    });

    setDatatableOrderLogs();
});

/* FUNCIONES AUXILIARES */
function setDatatableHistory() {

    let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
    let company = selected_carrier.data('company');
    let expedition_number = jQuery('#order_exp_number_hidden').val();

    let order_id = jQuery('#id_order_hidden').val();

    if (!order_id) {
        order_id = jQuery('#sga_id_order_hidden').val();
        company = jQuery('#sga_order_company_hidden').val();
    }

    var data_history = {
        ajax: true,
        action: 'getOrderStatus',
        order_id: order_id,
        sender_id: jQuery('#senderSelect').val(),
        company: company,
        order_form: getFormData('order_form')
    };

    if (expedition_number != '') {

        var rand = 'rand=' + new Date().getTime();
        var ajaxtrue = '&ajax=true';

        jQuery.ajax({
            url: AdminCorreosOficialOrderUrl + '&' + rand + ajaxtrue,
            type: 'POST',
            data: data_history,
            cache: false,
            processData: true,
            error: function(xhr, status, error) {
    
                // Hacemos lista de errores
                let errors = '<ul class="mb-0">';
    
                if (xhr.status == 500) {
                    errors += '<li>' + xhr.responseJSON.mensajeRetorno + '</li>';
                } else {
                    xhr.responseJSON.forEach((error) => {
                        errors += '<li>' + error.mensajeRetorno + '</li>';
                    });
                }
    
                errors += '</ul>';
    
                jQuery('#error_register strong').html(errors);
                jQuery('#error_register').removeClass('hidden-block');
            },
            success: function (parsed_data) {
                historic_table.clear().draw();
                historic_table.rows.add(parsed_data.events);
                historic_table.columns.adjust().draw();
                jQuery('.history-container').removeClass('hidden-block');
            }
        });

    }
}

function setDatatableOrderLogs() {

    let order_id = jQuery('#id_order_hidden').val();
    if (!order_id) {
        order_id = jQuery('#sga_id_order_hidden').val();
    }

    var data_order_logs = {
        ajax: true,
        action: 'getOrderLogs',
        order_id: order_id
    };

    jQuery.ajax({
        url: AdminCorreosOficialOrderUrl + '&rand=' + new Date().getTime() + '&ajax=true',
        type: 'POST',
        data: data_order_logs,
        cache: false,
        processData: true,
        error: function(xhr, status, error) {

        },
        success: function (parsed_data) {
            order_logs_table.clear().draw();
            order_logs_table.rows.add(parsed_data);
            order_logs_table.columns.adjust().draw();
        }
    });

}

function getFormData($form_id) {
    var config = {};
    jQuery('#' + $form_id + ' input:hidden').each(function () {
        config[this.name] = this.value;
    });
    jQuery('#' + $form_id + ' input:text').each(function () {
        config[this.name] = this.value;
    });
    jQuery('#' + $form_id + ' input:checkbox').each(function () {
        if (jQuery(this).is(':checked')) {
            config[this.name] = 1;
        } else {
            config[this.name] = 0;
        }
    });
    jQuery('#' + $form_id + ' input:radio').each(function () {
        if (jQuery(this).is(':checked')) {
            config[this.name] = 1;
        } else {
            config[this.name] = 0;
        }
    });
    jQuery('#' + $form_id + ' select').each(function () {
        config[this.name] = this.value;
    });
    jQuery('#' + $form_id + ' textarea').each(function () {
        config[this.name] = this.value;
    });
    return config;
}



function managePrintLabel(bultos) {
    if (bultos > 5) {
        jQuery('#print_label').attr('checked', false);
        jQuery('#print_label').attr('disabled', true);
        jQuery('.alert-more-5-labels').removeClass('hidden-block');
    } else {
        jQuery('#print_label').attr('disabled', false);
        jQuery('.alert-more-5-labels').addClass('hidden-block');
    }
}

function manageDeliverySaturday(company) {
    if (company == 'CEX') {
        jQuery('#delivery_saturday_container').removeClass('hidden-block');
    } else {
        jQuery('#delivery_saturday').prop('checked', false);
        jQuery('#delivery_saturday_container').addClass('hidden-block');
    }
}

function manageReturnCustomDocPackage(company) {
    var require_customs_doc = jQuery('#require_customs_doc_hidden').val();
    if (require_customs_doc) {
        if (company == 'Correos') {
            jQuery('.customs-correos-container-return').removeClass('hidden-block');
            jQuery('.correos-num-parcels-return-container').addClass('hidden-block');
            jQuery('#general-return-pickup-container').removeClass('hidden-block');
            jQuery('#pickupReturnButton').removeClass('hidden-block');
            jQuery('#save-return-pickup-container').addClass('hidden-block');
        } else {
            jQuery('.customs-correos-container-return').addClass('hidden-block');
            jQuery('.correos-num-parcels-return-container').removeClass('hidden-block');
            jQuery('#general-return-pickup-container').removeClass('hidden-block');
            jQuery('#pickupReturnButton').addClass('hidden-block');
            jQuery('#save-return-pickup-container').removeClass('hidden-block');
            jQuery('#correos-options-pickup-return-container').addClass('hidden-block');
            jQuery('#generate_return_pickup').addClass('hidden-block');
        }
    } else {
        jQuery('.customs-correos-container-return').addClass('hidden-block');
    }
}

function manageCodeAT() {
    const selectedCarrier = jQuery('#input_select_carrier').find('option:selected');
    const company = selectedCarrier.data('company');
    const customerCountry = jQuery('#customer_country').val();
    const senderCountry = jQuery('#sender_country').val();

    const codeAtContainer = jQuery('#code_at_container');
    const requireCustomsDoc = jQuery('#require_customs_doc');

    if (company === 'CEX') {
        requireCustomsDoc.addClass('hidden-block');
        if (customerCountry === 'PT' && senderCountry === 'PT') {
            codeAtContainer.removeClass('hidden-block');
        } else {
            codeAtContainer.addClass('hidden-block');
        }
    } else if (company === 'Correos') {
        codeAtContainer.addClass('hidden-block');
        if (customerCountry !== senderCountry) {
            requireCustomsDoc.removeClass('hidden-block');
        } else {
            requireCustomsDoc.addClass('hidden-block');
        }
    }
}

function cleanStatusDatatable() {
    historic_table.clear().draw();
    jQuery('.history-container').removeClass('hidden-block');
}

function generateReturnPickup() {

    if (!jQuery('#return_package_type').val()) {
        jQuery('#return_package_type').addClass('error');
        return
    }

    jQuery('#processingReturnPickupButtonMsg').removeClass('hidden-block');
    jQuery('#returnPickupButtonMsg').addClass('hidden-block');
    jQuery('#generate_return_pickup').attr('disabled', true);

    var selected_carrier_return = jQuery('#input_select_carrier_return').find('option:selected');
    var company = selected_carrier_return.data('company');

    // Producto del pedido, no de la devolución
    let selected_carrier = jQuery('#input_select_carrier').find('option:selected');
    let id_product = selected_carrier.data('id_product');
    
    var id_carrier = 0;

    let print_label = 0;

    if (jQuery('#return_print_label').is(':checked')) {
        print_label = 1;
    }

    var data = {
        ajax: true,
        action: 'generatePickup',
        mode_pickup: 'return',
        id_order: jQuery('#id_order_hidden').val(),
        bultos: jQuery('#correos-num-parcels-return').val(),
        expedition_number: jQuery('#return_exp_number_hidden').val(),
        order_reference: jQuery('#order_reference').val(),
        pickup_date: jQuery('#return_pickup_date').val(),
        sender_from_time: jQuery('#return_sender_from_time').val(),
        sender_to_time: jQuery('#return_sender_to_time').val(),
        sender_address: jQuery('#customer_address').val(),
        sender_city: jQuery('#customer_city').val(),
        sender_cp: jQuery('#customer_cp').val(),
        sender_name: jQuery('#customer_firstname').val() + ' ' + jQuery('#customer_lastname').val(),
        sender_contact: jQuery('#customer_firstname').val() + ' ' + jQuery('#customer_lastname').val(),
        sender_phone: jQuery('#customer_phone').val(),
        sender_email: jQuery('#customer_email').val(),
        sender_nif_cif: jQuery('#customer_dni').val(),
        sender_country: jQuery('#customer_country').val(),
        id_sender: jQuery('#senderSelect').val(),
        producto: selected_carrier_return.val(),
        id_product: id_product,
        package_type: jQuery('#return_package_type').val(),
        print_label: print_label,
        company: company,
        id_carrier: id_carrier,
        default_sender_email: jQuery('#default_sender_email').val(),
        customer_cp: jQuery('#sender_cp').val(),
        customer_country: jQuery('#sender_country').val()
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

            jQuery('#processingReturnPickupButtonMsg').addClass('hidden-block');
            jQuery('#returnPickupButtonMsg').removeClass('hidden-block');
            jQuery('#generate_return_pickup').prop('disabled', false);
        },
        success: function (parsed_data) {
            if (parsed_data.codigoRetorno == '0') {
                jQuery('#pickup_return_code_hidden').val(parsed_data.codSolicitud);
                location.reload();
                return;
            } else {
                jQuery('#error_register_return strong').html(parsed_data.mensajeRetorno);
                jQuery('#error_register_return').removeClass('hidden-block');
                jQuery('#success_register_return').addClass('hidden-block');
            }
            jQuery('#processingReturnPickupButtonMsg').addClass('hidden-block');
            jQuery('#returnPickupButtonMsg').removeClass('hidden-block');
            jQuery('#generate_return_pickup').attr('disabled', false);
        }
    });
}
