jQuery(document).ready(function ($) {
    
    var data_customer_code_request;
    var customerTable;
    var customerToBeRemoved;
    var row;

    // Ocultamos contenedores de conectado
    $('.connected').hide();

    validateCorreosUser();
    
    /* Validaciones Correos */
    $('#CorreosCustomerDataForm').validate({
        rules: {
            CorreosClientID: {
                minlength: 30,
                maxlength: 80,
                required: function () {
                    return (
                        (
                            jQuery("#CorreosUser").val().trim() === "" &&
                            jQuery("#CorreosPassword").val().trim() === "" &&
                            jQuery("#CorreosOv2Code").val().trim() === ""
                        ) || (
                            jQuery("#CorreosSecretID").val().trim() !== ""
                        )
                    );
                },
            },
            CorreosSecretID: {
                minlength: 30,
                maxlength: 80,
                required: function () {
                    return (
                        (
                            jQuery("#CorreosUser").val().trim() === "" &&
                            jQuery("#CorreosPassword").val().trim() === "" &&
                            jQuery("#CorreosOv2Code").val().trim() === ""
                        ) || (
                            jQuery("#CorreosClientID").val().trim() !== ""
                        )
                    );
                },
            },
            CorreosContract: {
                required: true,
                minlength: 8,
                maxlength: 8
            },
            CorreosCustomer: {
                required: function () {
                    return jQuery("#CorreosClientID").val().trim() === "";
                },
                minlength: 8,
                maxlength: 10
            },
            CorreosKey: {
                required: true,
            },
            // CorreosUser: {
            //     required: function () {
            //         return $("#CorreosClientID").val().trim() === "";
            //     },
            //     minlength: 3,
            //     maxlength: 20
            // },
            // CorreosPassword: {
            //     required: function () {
            //         return $("#CorreosClientID").val().trim() === "";
            //     },
            //     maxlength: 20
            // },
            // CorreosOv2Code: {
            //     required: function () {
            //         return $("#CorreosClientID").val().trim() === "";
            //     },
            //     email: true,
            //     minlength: 3,
            //     maxlength: 150
            // }
        },
        messages: {
            CorreosClientID: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 30 ' + characters,
                maxlength: maxLengthMessage + ' 80 ' + characters,
            },
            CorreosSecretID: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 30 ' + characters,
                maxlength: maxLengthMessage + ' 80 ' + characters,
            },
            CorreosContract: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 10 ' + characters,
                maxlength: maxLengthMessage + ' 10 ' + characters,
            },
            CorreosCustomer: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 8 ' + characters,
                maxlength: maxLengthMessage + ' 10 ' + characters,
            },
            CorreosKey: {
                required: requiredCustomMessage,
            },
            CorreosUser: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 3 ' + characters,
                maxlength: maxLengthMessage + ' 20 ' + characters,
            },
            CorreosPassword: {
                required: requiredCustomMessage,
                maxlength: maxLengthMessage + ' 20 ' + characters,
            }
        },
        submitHandler: function () {
            var formElement = document.getElementById('CorreosCustomerDataForm');

            /** Procesamos el formulario de Alta/Modificación Cliente de Correos */
            $.ajax({
                url: AdminCorreosOficialCustomerDataProcess,
                type: 'POST',
                data: new FormData(formElement),
                contentType: false,
                cache: false,
                processData: false,
                success: function (parsed_data) {

                    if (parsed_data.error == 'ERROR 10501') {
                        showModalErrorWindow(parsed_data.desc);
                    } else if(parsed_data.status_code == '443') {
                        showModalErrorWindow('ERROR ' + parsed_data.codigoRetorno + ': ' + parsed_data.mensajeRetorno);
                    } else {
                        $('#idCorreos').val(parsed_data);
                        $('#CustomerDataDataTable').DataTable().ajax.reload();

                        jQuery('#SendersDataTable').DataTable().ajax.reload();
                        reloadSenderContractsSelects();

                        if ($('#CorreosContract').prop('disabled') == false) {
   
                            signUpCorreosCustomer(false, parsed_data).then(isConnected => {
                                if (isConnected) {
                                    disableCorreosForm();
                                    jQuery('#cocexUserLoggin').addClass('hidden-block');
                                }else{
                                    jQuery('#CorreosCustomerDataSaveButton').val(editButton.toUpperCase());
                                    jQuery('#cocexUserLoggin').addClass('hidden-block');
                                }
                            }).catch(error => {
                                showModalErrorWindow(error);
                            });
                        } else {
                            enableCorreosForm();
                        }

                    }
                },
                error: function (e) {
                    showModalErrorWindow('ERROR 10502: ' + customer_technical_error);
                    jQuery('#cocexUserLoggin').addClass('hidden-block');
                }
            });
        }
    }); // Fin Validaciones Correos

    /* Validaciones Cex */
    $('#CEXCustomerDataForm').validate({
        rules: {
            CEXCustomer: {
                required: true,
                minlength: 9,
                maxlength: 9
            },
            CEXUser: {
                required: true,
                minlength: 3,
                maxlength: 20
            },
            CEXPassword: {
                required: true,
                minlength: 3,
                maxlength: 20
            }
        },
        messages: {
            CEXCustomer: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 9 ' + characters,
                maxlength: maxLengthMessage + ' 9 ' + characters
            },
            CEXUser: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 3 ' + characters,
                maxlength: maxLengthMessage + ' 20 ' + characters
            },
            CEXPassword: {
                required: requiredCustomMessage,
                minlength: minLengthMessage + ' 3 ' + characters,
                maxlength: maxLengthMessage + ' 20 ' + characters
            }
        },

        submitHandler: function () {
            var formElement = document.getElementById('CEXCustomerDataForm');
            
            /** Procesamos el formulario de Alta/Modificación Cliente de Correos*/
            $.ajax({
                url: AdminCorreosOficialCustomerDataProcess,
                type: 'POST',
                data: new FormData(formElement),
                contentType: false,
                cache: false,
                processData: false,
                success: function (parsed_data) {

                    if (parsed_data.error == 'ERROR 10501') {
                        showModalErrorWindow(parsed_data.desc);
                    } else if (parsed_data.status_code == '443') {
                        showModalErrorWindow('ERROR ' + parsed_data.codigoRetorno + ': ' + parsed_data.mensajeRetorno);
                    } else {
                        $('#idCEX').val(parsed_data);
                        $('#CustomerDataDataTable').DataTable().ajax.reload();

                        jQuery('#SendersDataTable').DataTable().ajax.reload();
                        reloadSenderContractsSelects();

                        if (jQuery('#CEXCustomer').prop('disabled') == false) {
                            
                            signUpCexCustomer(false, parsed_data).then(isConnected => {
                                if (isConnected) {
                                    disableCEXForm();
                                    jQuery('#cocexUserLoggin').addClass('hidden-block');
                                }else{
                                    jQuery('#CEXCustomerDataSaveButton').val(editButton.toUpperCase());                                   
                                    jQuery('#cocexUserLoggin').addClass('hidden-block');
                                    
                                }
                            }).catch(error => {
                                showModalErrorWindow(error);
                            });

                        } else {
                            enableCEXForm(parsed_data ? editButton.toUpperCase() : false);
                        }

                    }
                },
                error: function (e) {
                    showModalErrorWindow('ERROR 10503: ' + customer_technical_error);
                    jQuery('#cocexUserLoggin').addClass('hidden-block');
                }
            });
        }
    }); // Fin Validaciones CEX

    function signUpCorreosCustomer(pageReady, id_code = null) {
        return new Promise((resolve, reject) => {
            $.ajax({
                type: 'post',
                url: AdminCorreosOficialCustomerDataProcess,
                data: {
                    action: 'checkAccount',
                    codes_id: id_code,
                },
                success: function (response) {
                var obj = JSON.parse(response);

                    if (obj.success) {
                        if (pageReady == false) {
                            showResponseMessage(obj.error_code);
                        }
                        resolve(true);
                    } else {
                        showResponseMessage(obj.error_code);
                        resolve(false);
                    }
                },
                error: function () {
                    // Manejar errores de la llamada AJAX
                    reject(soapFeatureInstallErrorMessage);
                }
            });
        });
    }

    function signUpCexCustomer(pageReady, id_code = null) {
        return new Promise((resolve, reject) => {
            $.ajax({
                type: 'post',
                url: AdminCorreosOficialCustomerDataProcess,
                data: {
                    action: 'checkAccount',
                    codes_id: id_code,
                },
               success: function (response) {
                var obj = JSON.parse(response);

                    if (obj.success) {
                        if (pageReady == false) {
                            showResponseMessage(obj.error_code);
                        }
                        resolve(true);
                    } else {
                        showResponseMessage(obj.error_code);
                        resolve(false);
                    }
                },
                error: function () {
                    // Manejar errores de la llamada AJAX
                    reject(soapFeatureInstallErrorMessage);
                }
            });
        });
    }

    /* *******************************************************************************************************
        *                                 DATA TABLE
        **********************************************************************************************************/

    // Añadir
    $('#add-new-contract').on('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        logginForm = jQuery('#cocexUserLoggin');

        if(logginForm.hasClass('hidden-block')) {
            logginForm.removeClass('hidden-block');
        } else if (!logginForm.hasClass('hidden-block')) {
            logginForm.addClass('hidden-block');
        }

        const position = jQuery('#customer_data').offset().top;
        animateScroll(position, 500);

        disableCorreosForm(false);
        disableCEXForm(false);
    });

    // Modificar
    $('#CustomerDataDataTable').on('click', 'td.editor-edit', function (e) {
        e.preventDefault();

        const position = jQuery('#customer_data').offset().top;
        animateScroll(position, 500);

        // obtenemos la fila del datatable
        customerTable = $('#CustomerDataDataTable').DataTable();
        row = customerTable.row($(this).parent('tr'));
        var id = customerTable.row(row).data().id;
        jQuery('#cocexUserLoggin').removeClass('hidden-block');

        // Obtenemos datos a editar
        new Promise(function(resolve, reject) {
            jQuery.ajax({
                type: 'post',
                url: getCustomerCode,
                data: {
                    action: 'getCustomerCode',
                    id: id
                },
                success: function (data) {
                    resolve(data);
                },
                error: function (error) {
                    reject(error);
                }
            });
        }).then(function(data) {
            var obj = JSON.parse(data);

            if (obj.company == 'Correos') {
                enableCorreosForm();
                disableCEXForm();
                $('#CorreosCompany').val(obj.company);
                $('#idCorreos').val(obj.id);
                $('#CorreosClientID').val(obj.CorreosClientID);
                $('#CorreosContract').val(obj.CorreosContract);
                $('#CorreosCustomer').val(obj.CorreosCustomer);
                $('#CorreosKey').val(obj.CorreosKey);
                $('#CorreosOv2Code').val(obj.CorreosOv2Code);
                $('#CorreosUser').val(obj.CorreosUser);
                $('#CorreosPassword').val(obj.CorreosPassword);
            } else if (obj.company == 'CEX') {
                enableCEXForm();
                disableCorreosForm();
                $('#CEXCompany').val(obj.company);
                $('#idCEX').val(obj.id);
                $('#CEXCustomer').val(obj.CEXCustomer);
                $('#CEXUser').val(obj.CEXUser);
            } else {
                alert('ERROR CORREOS OFICIAL 10014: No se ha seleccionado ningún cliente');
            }
            
        }).catch(function(error) {
            console.error(error);
        });

    });

    // Eliminar
    $('#CustomerDataDataTable').on('click', 'td.editor-delete', function (e) {

        const target = jQuery(e.target).closest('a');

        // Si no hay botón o el botón está deshabilitado, salir.
        if (!target.length || target.hasClass('delete-btn-disabled')) {
            return;
        }
        
        e.preventDefault();
        e.stopPropagation();

        let deleteAllowed = true;

        customerTable = $('#CustomerDataDataTable').DataTable();
        row = customerTable.row($(this).parent('tr'));

        var id = customerTable.row(row).data().id;
        customerToBeRemoved = $(this).prev().prev().html();

        // Comprobamos remitentes asociados
        let sendersTableData = $('#SendersDataTable').DataTable().ajax.json();
        sendersTableData.forEach(function(sender) {
            if(sender.correos_code == id || sender.cex_code == id){
                deleteAllowed = false;
                return;
            }
        });

        // Limpiamos formularios si hemos borrado.
        if (customerToBeRemoved == 'Correos') {
            disableCorreosForm();
        } else if (customerToBeRemoved == 'CEX') {
            disableCEXForm();
        }

        data_customer_code_request = {
            action: 'DeleteCustomerCode',
            CorreosOficialCustomerCode: id
        };

        $('#myModal').data('id', id).modal('show');

        if(deleteAllowed){
            $('#myModalTitle').html(confirmationTitle);
            $('#myModalDescription p').html(wantDeleteCustomer);
            $('#myModalActionButtonCustomerData').html(deleteButton);
            $('#myModal').find('.myModalActionButton').hide();
            $('#myModalCancelButton').show();
            $('#myModalActionButtonCustomerData').show();
        }else{
            $('#myModalTitle').html(errorTitle);
            $('#myModalDescription p').html(customerHaveSender);
            $('#myModal').find('.myModalActionButton').hide();
            $('#myModalCancelButton').show();
        }

        // Cancelar
        /* En back.js */
    });

    // Aceptar
    $('body').on('click', '#myModalActionButtonCustomerData', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        var id = $('#myModal').data('id');
        customerTable.row(row).remove().draw();
        $('#myModal').modal('hide');

        jQuery.post(AdminCorreosOficialCustomerDataProcess, data_customer_code_request, function (response) {
            if (customerToBeRemoved == 'CEX') {
                enableCEXForm();
                disableProducts('CEX');
                $('#CEXCustomerDataSaveButton').val(addButton);
                $('#CEXCustomerDataForm').find('input[type=text], textarea').val('');
                reloadSenderContractsSelects();
            } else if (customerToBeRemoved == 'Correos') {
                enableCorreosForm();
                disableProducts('Correos');
                $('#CorreosCustomerDataSaveButton').val(addButton);
                $('#CorreosCustomerDataForm').find('input[type=number], textarea').val('');
                $('#CorreosCustomerDataForm').find('input[type=text], textarea').val('');
                $('#CorreosCustomerDataForm').find('input[type=email], textarea').val('');
                reloadSenderContractsSelects();
            } else {
                alert('ERROR CORREOS OFICIAL 10015: No se ha seleccionado ningún cliente');
            }

        });
    });

    // Datatable Clientes
    $('#CustomerDataDataTable').DataTable({
        searching: false,
        paging: false,
        ordering: false,
        info: false,
        ajax: {
            url: getDataTableCustomerList,
            dataSrc: ''
        },
        language: {
            'url:': co_path_to_module+'/views/js/datatables/Spanish.json',
            emptyTable: noCustomersActive
        },
        columns: [
            { data: 'id' },
            {
                data: null,
                "render": function ( data, type, row ) {

                    if(row.status == true){
                        return '<div class="connected-status"><span>'+statusConnected+'</span></div>';
                    }else{
                        return '<div class="noconnected-status"><span>'+statusNotConnected+'</span></div>';
                    }
                    
                },
                orderable: false
            },
            { data: 'customer_code' },
            { data: 'company' },
            {
                data: null,
                className: 'dt-center editor-edit',
                defaultContent: '<a class="btn btn-primary"><i class="far fa-edit edit"></i></a>',
                orderable: false
            },
            {
                data: null,
                className: 'dt-center editor-delete',
                render: function (data, type, row) {
                    if ( (data.CorreosClientID != 'n/a' && data.CorreosPassword == 'n/a') || data.company == 'CEX') {
                        return '<a class="btn btn-danger delete-btn-active"><i class="far fa-trash-alt remove"></i></a>';
                    } else {
                        return '<a class="btn btn-danger delete-btn-disabled" style="visibility:hidden;"><i class="far fa-trash-alt remove"></i></a>';
                    }
                },
                orderable: false
            }
        ],
        columnDefs: [
            {
                targets: [0],
                visible: false
            },
            {
                targets: [1],
                visible: false
            }
        ]
    });

    // Acciones al cargar datos en la tabla de contratos
    $('#CustomerDataDataTable').on('draw.dt', function () {

        let customerTableData = $('#CustomerDataDataTable').DataTable().ajax.json();

        // Comprobamos productos de correos
        let findCorreos = customerTableData.find(function(code) {
            return code.company === "Correos";
        });

        if (findCorreos) {
            activeProducts("Correos");
        } else {
            disableProducts("Correos");
        }

        // Comprobamos productos de correos
        let findCEX = customerTableData.find(function(code) {
            return code.company === "CEX";
        });

        if (findCEX) {
            activeProducts("CEX");
        } else {
            disableProducts("CEX");
        }

        // Show hiden Aviso
        if(!findCorreos && !findCEX){
            $("#products_container_general").addClass('hidden-block');
            $("#advice_no_products").removeClass('hidden-block');
        }else{
            $("#advice_no_products").addClass('hidden-block');
            $("#products_container_general").removeClass('hidden-block');
        }

    });

    jQuery('#CorreosCustomerDataCancelButton').on('click', function() {
        jQuery('#cocexUserLoggin').addClass('hidden-block');
    });

    jQuery('#CEXCustomerDataCancelButton').on('click', function() {
        document.getElementById('CEXCustomerDataForm').reset();
        jQuery('#cocexUserLoggin').addClass('hidden-block');
    });    

    function activeProducts($company) {
        if ($company == 'Correos'){
            $("#products_container_correos").removeClass('hidden-block');
        } else if ($company == 'CEX'){
            $("#products_container_cex").removeClass('hidden-block');
        }
    }

    function disableProducts($company) {
        if ($company == 'Correos'){
            $("#products_container_correos").addClass('hidden-block');
        } else if ($company == 'CEX'){
            $("#products_container_cex").addClass('hidden-block');
        }
    }

    function disableCorreosForm(disabled = true) {

        // Limpiar validaciones	
        $('#CorreosCustomerDataForm').validate().resetForm();

        $('#idCorreos').val('');
        $('#CorreosClientID').prop('disabled', disabled).val('');
        $('#CorreosSecretID').prop('disabled', disabled).val('');
        $('#CorreosContract').prop('disabled', disabled).val('');
        $('#CorreosCustomer').prop('disabled', disabled).val('');
        $('#CorreosKey').prop('disabled', disabled).val('');
        $('#CorreosUser').prop('disabled', disabled).val('');
        $('#CorreosPassword').prop('disabled', disabled).val('');
        $('#CorreosUser').prop('disabled', disabled).val('');
        $('#CorreosPassword').prop('disabled', disabled).val('');
        $('#CorreosOv2Code').prop('disabled', disabled).val('');
        if(disabled){
            $('#CorreosCustomerDataSaveButton').attr('disabled');
            $('#CorreosCustomerDataSaveButton').addClass('disabled');
        }else{
            $('#CorreosCustomerDataSaveButton').removeClass('disabled');
        }
        $('#CorreosCustomerDataSaveButton').val(addButton);
    }

    function enableCorreosForm() {

        // Limpiar validaciones	
        $('#CorreosCustomerDataForm').validate().resetForm();

        $('#CorreosClientID').prop('disabled', false);
        $('#CorreosSecretID').prop('disabled', false);
        $('#CorreosContract').prop('disabled', false);
        $('#CorreosCustomer').prop('disabled', false);
        $('#CorreosKey').prop('disabled', false);
        $('#CorreosUser').prop('disabled', false);
        $('#CorreosPassword').prop('disabled', false);
        $('#CorreosUser').val('');
        $('#CorreosPassword').val('');
        $('#CorreosOv2Code').prop('disabled', false);
        $('#CorreosCustomerDataSaveButton').removeClass('disabled');
        $('#CorreosCustomerDataSaveButton').val(editButton);
    }

    function disableCEXForm(disabled = true) {

        // Limpiar validaciones	
        $('#CEXCustomerDataForm').validate().resetForm();

        $('#idCEX').val('');
        $('#CEXCustomer').prop('disabled', disabled).val('');
        $('#CEXUser').prop('disabled', disabled).val('');
        $('#CEXPassword').prop('disabled', disabled).val('');
        $('#CEXUser').prop('disabled', disabled).val('');
        $('#CEXPassword').prop('disabled', disabled).val('');
        if(disabled){
            $('#CEXCustomerDataSaveButton').attr('disabled');
            $('#CEXCustomerDataSaveButton').addClass('disabled');
        }else{
            $('#CEXCustomerDataSaveButton').removeClass('disabled');
        }
        $('#CEXCustomerDataSaveButton').val(addButton);
    }

    function enableCEXForm() {

        // Limpiar validaciones	
        $('#CEXCustomerDataForm').validate().resetForm();

        $('#CEXCustomer').prop('disabled', false);
        $('#CEXUser').prop('disabled', false);
        $('#CEXPassword').prop('disabled', false);
        $('#CEXUser').val('');
        $('#CEXPassword').val('');
        $('#CEXCustomerDataSaveButton').removeClass('disabled');
        $('#CEXCustomerDataSaveButton').val(editButton);
    }

    function animateScroll(position, timeSeq) {
        jQuery('html, body').animate({
            scrollTop: position,
        }, timeSeq);
    }

});

function reloadSenderContractsSelects() {
    return new Promise((resolve, reject) => {
        $.ajax({
            type: 'post',
            url: getCustomerCodes,
            data: {
                action: 'getCustomerCodes'
            },
            success: function (data) {
                resolve(data);
            },
            error: function (error) {
                reject(error);
            }
        });
    }).then(function(data) {
        let res = JSON.parse(data);

        // Eliminamos las optiones para actualizar las nuevas
        let selectCorreosCode = jQuery('#correos_code');
        selectCorreosCode.find('option[value!=""]').remove();

        if (res.codigoRetorno == '1') {
            $('#CustomerDataDataTable td.dataTables_empty').text(res.mensajeRetorno);
        } else {

            if (res.correos) {
                res.correos.forEach(function(element) {
                    selectCorreosCode.append('<option value="' + element.id + '">' + element.CorreosContract + '/' + element.CorreosCustomer + '</option>');
                });

                // si tenemos resultaos seleciconado el id más pequeño
                if (res.correos.length > 0) {
                    selectCorreosCode.val(res.correos[0].id);
                }
            }

            let selectCEXCode = jQuery('#cex_code');
            selectCEXCode.find('option[value!=""]').remove();

            if (res.CEX) {
                // Añadimos las opciones
                res.cex.forEach(function(element) {
                    selectCEXCode.append('<option value="' + element.id + '">' + element.CEXCustomer + '</option>');
                });

                // si tenemos resultaos seleciconado el id más pequeño
                if (res.cex.length > 0) {
                    selectCEXCode.val(res.cex[0].id);
                }
            }
        }
    }).catch(function(error) {
        console.error(error);
    });

}