jQuery(document).ready(function ($) {

    $('#SGAConfigurationDataForm').validate({
        rules: {
            SGAOwner: {
                required: function (element) {
                    return $('#ActivateSGA').is(':checked');
                },
            },
            SGACustomer: {
                required: function (element) {
                    return $('#ActivateSGA').is(':checked');
                },
            },
            SGAStore: {
                required: function (element) {
                    return $('#ActivateSGA').is(':checked');
                },
            },
        },
        /* Mensaje custom por campo  */
        messages: {
            SGAOwner: {
                required: sgaOwnerRequired,
            },
            SGACustomer: {
                required: sgaCustomerRequired,
            },
            SGAStore: {
                required: sgaStoreRequired,
            },
        },

        submitHandler: function () {

            $.ajax({
                url: AdminCorreosOficialSGAProcess + '&action=saveConfiguration',
                type: 'POST',
                dataType: 'json',
                data: new FormData(document.getElementById('SGAConfigurationDataForm')),
                contentType: false,
                cache: false,
                processData: false,
                success: function (data) {
                    if (!data.success) {
                        showModalErrorWindow(data.message);
                    } else {
                        showModalInfoWindow(sgaConfigurationSaved);
                    }
                },
                error: function (e) {
                    var message = 'Error al enviar el formulario Configuración del Logística.';
                    if (e.responseJSON && e.responseJSON.mensajeRetorno) {
                        var message = e.responseJSON.mensajeRetorno;
                    }
                    showModalErrorWindow(message);
                }
            });
        }
    });

    // Detectamos cambios en el checkbox de activar SGA
    $('#ActivateSGA').change(function () {
            // Limpiamos estados de validación
            $('#SGAOwner').valid();
            $('#SGACustomer').valid();
            $('#SGAStore').valid();

            // Si se activa el SGA, mostramos los campos de configuración
            if ($(this).is(':checked')) {
                $('#SGAConfigurationDataBlock').show();
            }
            // Si se desactiva el SGA, ocultamos los campos de configuración
            else {
                $('#SGAConfigurationDataBlock').hide();
            }
        }
    );

    // Detectamos cambios en el checkbox de activar seguimiento automatico del pedido
    // Despliega opciones de estados
    $('#SGAOrderStatusTracking').change(function () {
            // Si se activa el SGA, mostramos los campos de configuración
            if ($(this).is(':checked')) {
                $('#order-tracking-options').show();
            }
            // Si se desactiva el SGA, ocultamos los campos de configuración
            else {
                $('#order-tracking-options').hide();
            }
        }
    );
    
    const selects = document.querySelectorAll(".sgaOrderStatusSelect");

    function actualizarOpciones() {
        // Obtener todos los valores seleccionados
        const seleccionados = Array.from(selects).map(s => s.value).filter(v => v !== "");

        // Para cada select
        selects.forEach(select => {
        // Guardar el valor actual
        const valorActual = select.value;

        // Recorrer opciones y habilitar/deshabilitar
        Array.from(select.options).forEach(opt => {
            if (opt.value === "" || opt.value === valorActual) {
            opt.disabled = false; // Mantener habilitado el placeholder y lo elegido
            } else {
            opt.disabled = seleccionados.includes(opt.value); // Deshabilitar si ya está en otro select
            }
        });
        });
    }

    // Ejecutar al cargar y cuando cambie cualquiera
    selects.forEach(select => {
        select.addEventListener("change", actualizarOpciones);
    });

    actualizarOpciones();

});
