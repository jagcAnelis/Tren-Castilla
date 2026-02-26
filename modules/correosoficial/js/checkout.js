/**
 *  Selector de Oficinas y CityPaq
 */

jQuery(document).ready(function (e) {

    const actionCityPaq = 'SearchCityPaqByPostalCode';
    const actionOffice = 'SearchOfficeByPostalCode';
    const actionPudoCEX = 'SearchPudoCEXByPostalCode';

    let googleMap = [];

    let carriersData = [];

    // SABER SI HA CARGADO EL MODULO ONEPAGECHECKOUTPS
    if (jQuery('#onepagecheckoutps').length > 0) {
        let isFirstTime = false;
        
        //BOTONES PARA CHECKOUT Y SELECCION DE TRANSPORTISTAS 
        jQuery('#hide_carrier_embed').on('click', hideElements);
        jQuery('#onepagecheckoutps_step_two').on('click', function() {
            manageCarriers();
            isFirstTime = true;
        });
        
        // OCULTA EL CONTENIDO SOBRANTE DE LOS TRANSPOSTISTAS
        function hideElements() {
            setTimeout(() => {
                jQuery('.carrier-extra-content').hide();
            }, 2000);
        }
        
        // MUESTRA SOLO EL TRANSPORTISTA SELECCIONADO.
        function manageCarriers() {
            let actualCarrierSelected = jQuery('input[type="radio"]:checked');
            let hideCarrierEmbedVisible = jQuery('#hide_carrier_embed').is(':visible');
    
            if (!hideCarrierEmbedVisible) return;
    
            jQuery('.carrier-extra-content_selected').attr('id', 'carrier-extra-content');
    
            let elementoCorreosOficial = actualCarrierSelected.closest('.delivery-option').find('.carrier-extra-content .correos_oficial');
            elementoCorreosOficial.attr('id', 'carrier-extra-content_selected');
    
            elementoCorreosOficial.show();
            
            // Comprueba si es la primera vez que accede a la seleccion de transportistas
            if (!isFirstTime) return; 
    
            let radioButton = jQuery('.delivery-options-list input[type="radio"]:checked');
            radioButton.removeAttr('checked');
    
            isFirstTime = true;
        }
    }

    // EVENTO CAMBIO DE TRANSPORTISTA
    let carrierSelected = jQuery('input[type="radio"][name^="delivery_option["][name$="]"]:checked');
    let radioButtonsCarriers = jQuery('input[type="radio"][name^="delivery_option["][name$="]"]');
    radioButtonsCarriers.on('change', function () {
        
        carrierSelected = jQuery(this);
        let carrierId = parseInt(carrierSelected.val());
        
        // Verificar si es un transportista de Correos usando el array carriersData
        let carrierData = carriersData[carrierId];
        
        // Si no está en carriersData, no es un transportista de Correos
        if (carrierData == undefined) {
            clearRequest();
            return;
        }
        
        // Es un transportista de Correos, insertar los datos guardados
        if (carrierData.action == actionCityPaq) {
            insertCityPaq(carrierData.selected_location, carrierId);
        }
        if (carrierData.action == actionOffice) {
            insertOffice(carrierData.selected_location, carrierId);
        }
        if (carrierData.action == actionPudoCEX) {
            insertPudoCEX(carrierData.selected_location, carrierId);
        }

    });

    // OBTENEMOS SELECTORES CARGADOS
    let citypaqCarriers = jQuery('[id^="citypaq_selector_"]');
    let officeCarriers = jQuery('[id^="office_selector_"]');
    let pudoCEXCarriers = jQuery('[id^="pudocex_selector_"]');

    // CITYPAQS
    citypaqCarriers.each(function (index, element) {

        // Obtenemos el value del elemento
        let carrierId = jQuery(element).val();

        // Elementos del DOM
        let currentReference = jQuery('#citypaq_reference_' + carrierId);
        let currentPostcode = jQuery('#citypaq_postcode_' + carrierId);
        let inputSearch = jQuery('#SearchCityPaqByCPInput_' + carrierId);
        let buttonSearch = jQuery('#SearchCityPaqByCpButton_' + carrierId);
        let selectCityPaqs = jQuery('#CityPaqSelect_' + carrierId);
        let scheduleAndMap = jQuery('#scheduleAndMap_' + carrierId);

        // Ocultamos horario y mapa
        scheduleAndMap.hide();

        // Obtenemos locations para los citypaq
        setLocations(actionCityPaq, currentPostcode.val(), carrierId, selectCityPaqs, currentReference.val());

        // Añadimos postcode al input de búsqueda
        inputSearch.val(currentPostcode.val());
        inputSearch.keydown(function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                buttonSearch.click();
            }
        });

        // Añadimos evento click al botón de buscar citipaq
        buttonSearch.on('click', async function () {
            // Obtenemos el valor del input
            let searchPostcode = inputSearch.val();

            let searchPostalCodeSub;
            let shippingAddressPostalCodeSub;
            if (searchPostcode) {
                searchPostalCodeSub = searchPostcode.substring(0, 2);
            }

            if (currentPostcode.val()) {
                let shippingAddressPostalCode = currentPostcode.val();
                shippingAddressPostalCodeSub = shippingAddressPostalCode.substring(0, 2);
            }

            if (searchPostalCodeSub && shippingAddressPostalCodeSub) {
                if(searchPostalCodeSub != shippingAddressPostalCodeSub) {
                    alert(pickupPointSameProvince);
                    return false;
                }  
            }


            // set de locations
            try {
                let locations = await setLocationsForSearch(actionCityPaq, searchPostcode, carrierId, selectCityPaqs, null);
                let selected_location = locations[0];
                currentReference.val(selected_location.reference); // set current reference
                currentPostcode.val(searchPostcode); // set current postcode
            } catch (error) {
                alert(cityPaqPostCodeNotFound);
                inputSearch.val(currentPostcode.val()); // reset search input
            }
        });

        // Map
        if (defined_google_api_key == 1) {
            // verificar si google está cargado
            //if (typeof google !== 'undefined') {
                let newGoogleMaps = new google.maps.Map(document.getElementById('GoogleMapCorreos_' + carrierId), {
                    center: { lat: 40.234013044698884, lng: -3.768710630003362 },
                    zoom: 13,
                });

                googleMap[carrierId] = {
                    map: newGoogleMaps,
                    markers: [],
                };
            //}
        }
    });

    // OFICINAS
    officeCarriers.each(function (index, element) {
        // Obtenemos el value del elemento
        let carrierId = jQuery(element).val();

        // Elementos del DOM
        let currentReference = jQuery('#office_reference_' + carrierId);
        let currentPostcode = jQuery('#office_postcode_' + carrierId);

        let extras = [];
        extras['depth']      = jQuery('#office_depth_' + carrierId);
        extras['width']      = jQuery('#office_width_' + carrierId);
        extras['height']     = jQuery('#office_height_' + carrierId);
        extras['perimetral'] = jQuery('#office_perimetral_' + carrierId);
        extras['cart_id']    = jQuery('#office_cart_id_' + carrierId);
        extras['company']    = jQuery('#office_company_' + carrierId);

        let inputSearch = jQuery('#SearchOfficeByCPInput_' + carrierId);
        let buttonSearch = jQuery('#SearchOfficeByCpButton_' + carrierId);
        let selectOffices = jQuery('#OfficeSelect_' + carrierId);
        let scheduleAndMap = jQuery('#scheduleAndMap_' + carrierId);

        // Ocultamos horario y mapa
        scheduleAndMap.hide();

        // Obtenemos locations para las oficinas
        setLocations(actionOffice, currentPostcode.val(), carrierId, selectOffices, currentReference.val(), extras);

        // Añadimos postcode al input de búsqueda
        inputSearch.val(currentPostcode.val());
        inputSearch.keydown(function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                buttonSearch.click();
            }
        });

        // Añadimos evento click al botón de buscar oficinas
        buttonSearch.on('click', async function () {
            // Obtenemos el valor del input
            let searchPostcode = inputSearch.val();

            let searchPostalCodeSub;
            let shippingAddressPostalCodeSub;
            if (searchPostcode) {
                searchPostalCodeSub = searchPostcode.substring(0, 2);
            }

            if (currentPostcode.val()) {
                let shippingAddressPostalCode = currentPostcode.val();
                shippingAddressPostalCodeSub = shippingAddressPostalCode.substring(0, 2);
            }

            if (searchPostalCodeSub && shippingAddressPostalCodeSub) {
                if(searchPostalCodeSub != shippingAddressPostalCodeSub) {
                    alert(pickupPointSameProvince);
                    return false;
                }  
            }
            
            // set de locations
            try {
                let locations = await setLocationsForSearch(actionOffice, searchPostcode, carrierId, selectOffices, null, extras);
                let selected_location = locations[0];
                currentReference.val(selected_location.reference); // set current reference
                currentPostcode.val(searchPostcode); // set current postcode
            } catch (error) {
                alert(officePostCodeNotFound);
                inputSearch.val(currentPostcode.val()); // reset search input
            }
        });

        // Map
        if (defined_google_api_key == 1) {
            // verificar si google está cargado
            //if (typeof google !== 'undefined') {
                let newGoogleMaps = new google.maps.Map(document.getElementById('GoogleMapCorreos_' + carrierId), {
                    center: { lat: 40.234013044698884, lng: -3.768710630003362 },
                    zoom: 13,
                });

                googleMap[carrierId] = {
                    map: newGoogleMaps,
                    markers: [],
                };
            //}
        }
    });

    // PUDOS CEX
    pudoCEXCarriers.each(function (index, element) {

        // Obtenemos el value del elemento
        let carrierId = jQuery(element).val();

        // Elementos del DOM
        let currentReference = jQuery('#pudocex_reference_' + carrierId);
        let currentPostcode  = jQuery('#pudocex_postcode_' + carrierId);

        let extras = [];
        extras['depth']      = jQuery('#pudocex_depth_' + carrierId);
        extras['width']      = jQuery('#pudocex_width_' + carrierId);
        extras['height']     = jQuery('#pudocex_height_' + carrierId);
        extras['perimetral'] = jQuery('#pudocex_perimetral_' + carrierId);
        extras['cart_id']    = jQuery('#pudocex_cart_id_' + carrierId);
        extras['company']    = jQuery('#pudocex_company_' + carrierId);

        let inputSearch      = jQuery('#SearchPudoCEXByCPInput_' + carrierId);
        let buttonSearch     = jQuery('#SearchPudoCEXByCpButton_' + carrierId);
        let selectPudoCEXs   = jQuery('#PudoCEXSelect_' + carrierId);
        let scheduleAndMap   = jQuery('#scheduleAndMap_' + carrierId);

        // Ocultamos horario y mapa
        scheduleAndMap.hide();

        // Obtenemos locations para los Pudo Cex
        setLocations(actionPudoCEX, currentPostcode.val(), carrierId, selectPudoCEXs, currentReference.val(), extras);

        // Añadimos postcode al input de búsqueda
        inputSearch.val(currentPostcode.val());
        inputSearch.keydown(function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                buttonSearch.click();
            }
        });

        // Añadimos evento click al botón de buscar citipaq
        buttonSearch.on('click', async function () {
            // Obtenemos el valor del input
            let searchPostcode = inputSearch.val();

            let searchPostalCodeSub;
            let shippingAddressPostalCodeSub;
            if (searchPostcode) {
                searchPostalCodeSub = searchPostcode.substring(0, 2);
            }

            if (currentPostcode.val()) {
                let shippingAddressPostalCode = currentPostcode.val();
                shippingAddressPostalCodeSub = shippingAddressPostalCode.substring(0, 2);
            }

            if (searchPostalCodeSub && shippingAddressPostalCodeSub) {
                if(searchPostalCodeSub != shippingAddressPostalCodeSub) {
                    alert(pickupPointSameProvince);
                    return false;
                }  
            }


            // set de locations
            try {
                let locations = await setLocationsForSearch(actionPudoCEX, searchPostcode, carrierId, selectPudoCEXs, null, extras);
                let selected_location = locations[0];
                currentReference.val(selected_location.reference); // set current reference
                currentPostcode.val(searchPostcode); // set current postcode
            } catch (error) {
                //inputSearch.val(currentPostcode.val()); // reset search input

                // reset select
                selectPudoCEXs.find('option').remove();
                selectPudoCEXs.append('<option value="none">' + collectionPointNotFound + '</option>');
                
                // Ocultamos horario y mapa
                scheduleAndMap.hide();

                // Limipiamos request
                clearRequest();

            }
        });

        // Map
        if (defined_google_api_key == 1) {

            // verificar si google está cargado
            //if (typeof google !== 'undefined') {

                let newGoogleMaps = new window.google.maps.Map(document.getElementById('GoogleMapCorreos_' + carrierId), {
                    center: { lat: 40.234013044698884, lng: -3.768710630003362 },
                    zoom: 13,
                });

                googleMap[carrierId] = {
                    map: newGoogleMaps,
                    markers: [],
                };
            //}
        }
    });

    // CONTROL MARCADORES EN MAPA
    function setGoogleMapsMarkers(carrierId, myLatLng, title) {
        if (defined_google_api_key == 1) {
            let carrierMap = googleMap[carrierId];
            if (carrierMap != undefined) {
                let map = googleMap[carrierId].map;
                let markers = googleMap[carrierId].markers;

                // Verificar si hay marcadores existentes para este transportista y eliminamos
                if (markers.length > 0) {
                    markers.forEach(function (marker) {
                        marker.setMap(null);
                    });
                }
                let marker = new google.maps.Marker({
                    position: myLatLng,
                    title: title,
                });

                marker.setMap(map);
                markers.push(marker);

                map.setCenter(myLatLng);
                map.setZoom(14);
            }
        }
    }

    // FUNCIÓN AUXILIAR PARA VERIFICAR SI UN TRANSPORTISTA ESTÁ SELECCIONADO
    function isCarrierSelected(carrierId) {
        let currentSelectedCarrier = jQuery('input[type="radio"][name^="delivery_option["][name$="]"]:checked');
        return currentSelectedCarrier.length > 0 && currentSelectedCarrier.val() == carrierId;
    }

    // CARGA EL SELECT DEL CARRIER PASADO
    function fillSelect(id_carrier, action, select, locations, currentReference, selectedOutput = null, isActiveSearch = false) {
        // Desactivamos evento change en el select
        select.off('change');

        // Eliminamos todos los options
        select.find('option').remove();

        // Si no tenemos currentReference o es una búsqueda activa, seleccionamos el primero
        if (!currentReference || isActiveSearch) {
            currentReference = locations[0].reference;
        }

        // Opción seleccionada para este select
        let option_selected = locations.find((location) => location.reference == currentReference);
        if(option_selected == undefined && locations.length > 0){
            option_selected = locations[0];
            currentReference = option_selected.reference;
        }

        // Carrier data
        updateCarrierData(
            id_carrier,
            action,
            option_selected
        );

        locations.forEach(function (location) {

            // Si tenemos guardado el punto de entrega para el carrito, lo seleccionamos
            if(location.cart){
                currentReference = location.reference;
                option_selected = location;
                updateCarrierData(id_carrier, action, option_selected);
            }

            if (currentReference == location.reference) {
                select.append('<option value=' + location.reference + ' selected>' + location.terminal + '</option>');

                // Ejecutar insert si es una búsqueda activa, o si este transportista está seleccionado, o si hay datos del carrito
                if (isActiveSearch || isCarrierSelected(id_carrier) || location.cart) {
                    if (action == actionCityPaq) {
                        insertCityPaq(location, id_carrier);
                    }

                    if (action == actionOffice) {
                        insertOffice(location, id_carrier);
                    }

                    if (action == actionPudoCEX) {
                        insertPudoCEX(location, id_carrier);
                    }
                }

            } else {
                select.append('<option value=' + location.reference + '>' + location.terminal + '</option>');
            }
        });

        // Mostramos horario, direccion y mapa para la opción seleccionada
        setScheduleAndMap(id_carrier, locations, currentReference, action);

        // Tras Cargar los options, activamos el evento change
        select.on('change', function () {

            // Configuramos horarios
            setScheduleAndMap(id_carrier, locations, jQuery(this).val(), action);

            let selected_location = locations.find((location) => location.reference == jQuery(this).val());

            // Guardamos en BD
            if (action == actionCityPaq) {
                insertCityPaq(selected_location, id_carrier);
            }

            if (action == actionOffice) {
                insertOffice(selected_location, id_carrier);
            }

            if (action == actionPudoCEX) {
                insertPudoCEX(selected_location, id_carrier);
            }
        });
    }

    // ACIONES HORARIOS Y MAPA
    function setScheduleAndMap(id_carrier, locations, reference, action) {
        let scheduleAndMap = jQuery('#scheduleAndMap_' + id_carrier);

        // buscamos en el array de locations el que tenga el reference seleccionado
        let locationSelected = locations.find((location) => location.reference == reference);
        if(locationSelected == undefined && locations.length > 0){
            locationSelected = locations[0];
        }

        // Mostramos horario, direccion y mapa
        scheduleAndMap.show();

        // Actualizamos horario, dirección y mapa del carrier para CityPaq
        if (action == actionCityPaq && locationSelected != undefined) {
            scheduleAndMap.find('.citypaq-address-info p.address').text(locationSelected.address);
            scheduleAndMap.find('.citypaq-address-info p.city').text(locationSelected.city);
            scheduleAndMap.find('.citypaq-address-info p.cp').text(locationSelected.cp);
            scheduleAndMap.find('.citypaq-terminal-info p').text(locationSelected.terminal);
            scheduleAndMap.find('.scheduleInfo p').text(locationSelected.schedule === '1' ? openingInfo : opening24hInfo);
        }

        // Actualizamos horario, dirección y mapa del carrier para Oficinas o Pudos de Cex
        if ((action == actionOffice || action == actionPudoCEX) && locationSelected != undefined) {
            scheduleAndMap.find('.office-address-info p.address').text(locationSelected.address);
            scheduleAndMap.find('.office-address-info p.city').text(locationSelected.city);
            scheduleAndMap.find('.office-address-info p.cp').text(locationSelected.cp);
            scheduleAndMap.find('.office-address-info p.phone').text(locationSelected.phone);
            scheduleAndMap.find('.office-terminal-info p').text(locationSelected.terminal);
            scheduleAndMap.find('.scheduleInfo p.timeScheduleLV').text(locationSelected.schedule.horarioLV);
            scheduleAndMap.find('.scheduleInfo p.timeScheduleS').text(locationSelected.schedule.horarioS);
            scheduleAndMap.find('.scheduleInfo p.timeScheduleF').text(locationSelected.schedule.horarioF);
        }

        // map
        setGoogleMapsMarkers(id_carrier, { lat: locationSelected.lat, lng: locationSelected.lng }, locationSelected.terminal);

    }

    // OBTIENE Y CARGA LOCATIONS
    function setLocations(action, postcode, id_carrier, select, currentReference, extras = null) {
        return new Promise(function (resolve, reject) {
            let results = new Array();
            let selectedOutput = null;

            let data = {
                ajax: true,
                action: action,
                postcode: postcode,
                id_carrier: id_carrier,
            };

            if(extras != null) {
                data['depth']      = extras['depth'].val();
                data['width']      = extras['width'].val();
                data['height']     = extras['height'].val();
                data['perimetral'] = extras['perimetral'].val();
                data['cart_id']    = extras['cart_id'].val();
                data['company']    = extras['company'].val();
            }

            jQuery.ajax({
                url: CorreosOficialCheckoutModuleFront,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                success: function (parsed_data) {

                    // Parseamos para CityPaq
                    if (action == actionCityPaq) {

                        parsed_data.forEach(function (location, index, array) {
                            let data = {
                                reference: location.reference,
                                address: location.address,
                                cart: location.cart,
                                city: location.city,
                                cp: location.zipcode,
                                terminal: location.name,
                                schedule: location.schedule,
                                phone: location.phone,
                                lat: parseFloat(location.lat),
                                lng: parseFloat(location.long),
                                raw: location.data,
                            };
                            results.push(data);
                        });

                    }

                    // Parseamos para Oficinas
                    if (action == actionOffice || action == actionPudoCEX) {

                        parsed_data.forEach(function (location, index, array) {

                            let data = {
                                reference: location.reference,
                                address: location.address,
                                cart: location.cart,
                                city: location.city,
                                cp: location.zipcode,
                                terminal: location.name,
                                schedule: {
                                    horarioLV: location.scheduleLV,
                                    horarioS: location.scheduleS,
                                    horarioF: location.scheduleF,
                                },
                                phone: location.phone,
                                lat: parseFloat(location.lat),
                                lng: parseFloat(location.long),
                                raw: location.data,
                            };
                            results.push(data);
                        });

                    }

                    // Si tenemos resultados
                    if (results.length > 0) {
                        fillSelect(id_carrier, action, select, results, currentReference, selectedOutput, false);
                        resolve(results);
                    } else {
                        reject(false);
                    }
    
                },
                error: function (e) {
                    reject(false);
                },
            });
        });
    }

    // OBTIENE Y CARGA LOCATIONS PARA BÚSQUEDAS ACTIVAS
    function setLocationsForSearch(action, postcode, id_carrier, select, currentReference, extras = null) {
        return new Promise(function (resolve, reject) {
            let results = new Array();
            let selectedOutput = null;

            let data = {
                ajax: true,
                action: action,
                postcode: postcode,
                id_carrier: id_carrier,
            };

            if(extras != null) {
                data['depth']      = extras['depth'].val();
                data['width']      = extras['width'].val();
                data['height']     = extras['height'].val();
                data['perimetral'] = extras['perimetral'].val();
                data['cart_id']    = extras['cart_id'].val();
                data['company']    = extras['company'].val();
            }

            jQuery.ajax({
                url: CorreosOficialCheckoutModuleFront,
                type: 'POST',
                data: data,
                cache: false,
                processData: true,
                success: function (parsed_data) {

                    // Parseamos para CityPaq
                    if (action == actionCityPaq) {

                        parsed_data.forEach(function (location, index, array) {
                            let data = {
                                reference: location.reference,
                                address: location.address,
                                cart: location.cart,
                                city: location.city,
                                cp: location.zipcode,
                                terminal: location.name,
                                schedule: location.schedule,
                                phone: location.phone,
                                lat: parseFloat(location.lat),
                                lng: parseFloat(location.long),
                                raw: location.data,
                            };
                            results.push(data);
                        });

                    }

                    // Parseamos para Oficinas
                    if (action == actionOffice || action == actionPudoCEX) {

                        parsed_data.forEach(function (location, index, array) {

                            let data = {
                                reference: location.reference,
                                address: location.address,
                                cart: location.cart,
                                city: location.city,
                                cp: location.zipcode,
                                terminal: location.name,
                                schedule: {
                                    horarioLV: location.scheduleLV,
                                    horarioS: location.scheduleS,
                                    horarioF: location.scheduleF,
                                },
                                phone: location.phone,
                                lat: parseFloat(location.lat),
                                lng: parseFloat(location.long),
                                raw: location.data,
                            };
                            results.push(data);
                        });

                    }

                    // Si tenemos resultados
                    if (results.length > 0) {
                        fillSelect(id_carrier, action, select, results, currentReference, selectedOutput, true);
                        resolve(results);
                    } else {
                        reject(false);
                    }
    
                },
                error: function (e) {
                    reject(false);
                },
            });
        });
    }

    function updateCarrierData(id_carrier, action, selected_location) {
        carriersData[id_carrier] = {
            action: action,
            selected_location: selected_location,
        };
    }

    function insertCityPaq(selected_location, id_carrier) {
        let data = {
            ajax: true,
            action: 'insertCityPaq',
            data: selected_location.raw,
            citypaq: selected_location.reference,
        };

        // Carrier data
        updateCarrierData(id_carrier, actionCityPaq, selected_location);

        insertReferenceCode(data);
    }

    function insertOffice(selected_location, id_carrier) {
        let data = {
            ajax: true,
            action: 'insertOffice',
            data: selected_location.raw,
            office: selected_location.reference,
        };

        // Carrier data
        updateCarrierData(id_carrier, actionOffice, selected_location);

        insertReferenceCode(data);
    }

    function insertPudoCEX(selected_location, id_carrier) {
        let data = {
            ajax: true,
            action: 'insertPudoCEX',
            data: selected_location.raw,
            pudocex: selected_location.reference,
        };

        // Carrier data
        updateCarrierData(id_carrier, actionPudoCEX, selected_location);

        insertReferenceCode(data);
    }

    function insertReferenceCode(data) {
        jQuery.ajax({
            url: CorreosOficialCheckoutModuleFront,
            type: 'POST',
            data: data,
            cache: false,
            processData: true,
            success: function (data) {},
            error: function (e) {
                alert('ERROR 18034: ' + ajaxError);
            },
        });
    }

    function clearRequest() {
        jQuery.ajax({
            url: CorreosOficialCheckoutModuleFront,
            type: 'POST',
            data: {
                ajax: true,
                action: 'clearRequest',
            },
            cache: false,
            processData: true,
            success: function (data) {},
            error: function (e) {
                alert('ERROR 18034: ' + ajaxError);
            },
        });
    }
});
