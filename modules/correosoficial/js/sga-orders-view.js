document.addEventListener('DOMContentLoaded', function () {
	
	// Mostrar mensaje guardado tras reload
	const storedMsg = sessionStorage.getItem('orderMessage');
	if (storedMsg) {
		const { text, type } = JSON.parse(storedMsg);

		if (type === 'success') {
			if (typeof showSuccessMessage === 'function') {
				showSuccessMessage(text);
			} else {
				alert(text);
			}
		} else if (type === 'error') {
			if (typeof showErrorMessage === 'function') {
				showErrorMessage(text);
			} else {
				alert(text);
			}
		}

		sessionStorage.removeItem('orderMessage');
	}

	document.querySelectorAll('.correosoficial_prepare_button').forEach(function (btn) {
		btn.addEventListener('click', function (e) {
			e.preventDefault();

			// ⛔ Salir si el botón ya fue desactivado
			if (this.classList.contains('correosoficial_prepare_button_disabled')) {
				return;
			}

			// Añadir loader al botón
			$(this).replaceWith(
				'<div class="ps-loading" style="float: left; padding-right: 10x"><div class="spinner"></div></div>'
			);

			const idOrder = this.dataset.id;
			const currentBtn = this;

			const urlParams = new URLSearchParams(window.location.search);
			const token = urlParams.get('_token');

			fetch(`${AdminCorreosOficialSGAProcess}&action=sendOrderToWarehouse`, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: new URLSearchParams({
					id_order: idOrder
				})
			})
				.then(res => res.json())
				.then(data => {
					if (data.status === 201) {
						let output;
						try {
							output = JSON.parse(data.output);
						} catch (e) {
							showErrorMessage(`Pedido ${idOrder}: Respuesta inválida del servidor`);
							return;
						}

						if (output.status === 'KO') {
							const msg = `Error en Pedido ${idOrder}: ${output.message || 'Fallo al preparar'}`;
							typeof showErrorMessage === 'function' ? showErrorMessage(msg) : alert(msg);

							// si en el mensaje de error se indica que el pedido ya ha sido enviado, cambiar clase del botón
							if (output.message.includes('KO:El pedido ya existe.')) { // Muy feo
								// 🔄 Cambiar clase del botón
								changeButtonState(currentBtn, idOrder, token);
							}

							sessionStorage.setItem('orderMessage', JSON.stringify({
								text: msg,
								type: 'error'
							}));
							location.reload(); // Recargar la página para actualizar el estado de los pedidos
						} else if (output.status === 'OK') {
							const msg = `Pedido ${idOrder}: ${output.message || 'Enviado correctamente al almacén'}`;
							typeof showSuccessMessage === 'function' ? showSuccessMessage(msg) : alert(msg);

							// 🔄 Cambiar clase del botón
							changeButtonState(currentBtn, idOrder, token);

							sessionStorage.setItem('orderMessage', JSON.stringify({
								text: msg,
								type: 'success'
							}));
							location.reload(); // Recargar la página para actualizar el estado de los pedidos
						}

					} else {
						const msg = `Error en Pedido ${idOrder}: ${data.returnMessage || 'Fallo al preparar'}`;
						typeof showErrorMessage === 'function' ? showErrorMessage(msg) : alert(msg);
						location.reload();
					}
				})
				.catch(() => {
					console.error('Error enviando el pedido al almacén');
					showErrorMessage(`Error en Pedido ${idOrder}: Error de red`);
					location.reload();
				});
		});
	});


	document.querySelectorAll('.correosoficial_order_log_button').forEach(function (btnLog) {
		btnLog.addEventListener('click', function (e) {
			e.preventDefault();
			const idOrder = this.dataset.orderId;

			fetch(`${AdminCorreosOficialSGAProcess}&action=getOrderLog`, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
					'X-Requested-With': 'XMLHttpRequest',
				},
				body: new URLSearchParams({
					id_order: idOrder
				})
			})
				.then(res => res.json())
				.then(response => {

					let html = "<table width='100%' border='1px'>";
					html += "<tr style='background-color:#dddddd;'>";
					html += "  <td width='10%'><b>Timestamp</b></td>";
					html += "  <td width='10%'><b>Acción</b></td>";
					html += "  <td width='40%'><b>Mensaje</b></td>";
					html += "  <td width='20%'><b>Info</b></td>";
					html += "  <td width='20%'><b>Url</b></td>";
					html += "</tr>";

					response.forEach((element) => {

						let info = (element.info === 'null') ? "" : element.info;
						let url = (element.url === 'null') ? "" : element.url;
						let bgcolor = (parseInt(element.id) % 2 === 0) ? "#ffffff" : "#eeeeee";

						html += "<tr style='background-color:" + bgcolor + "'>";
						html += "  <td style='vertical-align: baseline;' nowrap>" + element.timestamp + "</td>";
						html += "  <td style='vertical-align: baseline;'>" + element.action + "</td>";
						html += "  <td style='vertical-align: baseline;'>" + element.message + "</td>";
						html += "  <td style='vertical-align: baseline;'><pre>" + info + "</pre></td>";
						html += "  <td style='vertical-align: baseline;'>" + url + "</td>";
						html += "</tr>";

					});
					html += "</html>";

					// muestra el modal
					$('#order-log-modal').css('display', 'block');
					$('#content_order_id').html(idOrder);
					$('#content_html').html(html);

				})
				.catch((e) => console.error('Error en la solicitud AJAX: ' + e.message));
		});

	});

	// Maneja el evento de clic en el botón de cerrar el modal
	const closeBtn = document.querySelector('#order-log-modal .close');
	if (closeBtn) {
		closeBtn.addEventListener('click', function () {
			document.getElementById('order-log-modal').style.display = 'none';
		});
	}

	// Cerrar modal al hacer clic fuera del contenido del modal
	window.addEventListener('click', function (event) {
		const modal = document.getElementById('order-log-modal');
		if (event.target === modal) {
			modal.style.display = 'none';
		}
	});

});

// Creamos una funcion para el cambio de estado del botón
function changeButtonState(button, idOrder, token) {
	button.href = idOrder + "/view?_token=" + token;
	button.classList.remove('correosoficial_prepare_button');
	button.classList.add('correosoficial_prepare_button_disabled');
	button.disabled = true; // opcional: desactiva el botón
}
