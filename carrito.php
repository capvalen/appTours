
<?php
$host = preg_replace('#^www\.#i', '', parse_url('http://' . $_SERVER['HTTP_HOST'], PHP_URL_HOST));
/* if ($host === 'grupoeuroandino.com') include '../api/';
else include '/api'; */
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Carrito</title>
	<!-- CSS only -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	<link rel="stylesheet" href="https://grupoeuroandino.com/app/render/icofont/icofont.min.css">
	
	<!-- Javascript library. Should be loaded in head section -->
	<!-- <script type="text/javascript" src="https://static.micuentaweb.pe/static/js/krypton-client/V4.0/stable/kr-payment-form.min.js"  kr-public-key="99809654:publickey_tXwOD7MbbajQWgNUXaUU1UaIrlEqLFpESM2tz7weDTqNI"> </script> -->
	<script type="text/javascript" src="https://static.micuentaweb.pe/static/js/krypton-client/V4.0/stable/kr-payment-form.min.js"  kr-public-key="99809654:publickey_tXwOD7MbbajQWgNUXaUU1UaIrlEqLFpESM2tz7weDTqNI"> </script>

    <!-- theme and plugins. should be loaded in the HEAD section -->
    <link rel="stylesheet" href="https://static.micuentaweb.pe/static/js/krypton-client/V4.0/ext/classic-reset.css">
    <script type="text/javascript" src="https://static.micuentaweb.pe/static/js/krypton-client/V4.0/ext/classic.js"></script>
</head>
<body>
	<style>
		.gris { color: #adadad; }
		.form-control{border: 1px solid #ced4da!important;}
	</style>
	<div id="app" class="p-4">
		<div class="container" v-if="idProducto!=null">
			<div class="row ">
				<div class="col-12 col-lg-8 my-1">
					<div class="card">
						<div class="card-body">
							<h3>Datos del viajero</h3>
							<div class="row row-cols-1 row-cols-md-2">
							<div class="col">
									<div class="form-floating mb-3">
										<select class="form-select" id="floDni" aria-label=" ">
											<option value="1" selected>D.N.I.</option>
											<option value="2">Pasaporte</option>
											<option value="3">Carnet de extranjería</option>
										</select>
										<label for="floatingSelect">Documento</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control" id="txtDNI" placeholder="" v-model="documento" @keyup="buscarReniec()">
										<label for="floatingInput">N° Documento</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="txtNombres" placeholder=" " v-model="nombres">
										<label for="floatingInput">Nombres</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="txtApellidos" placeholder=" " v-model="apellidos">
										<label for="floatingInput">Apellidos</label>
									</div>
								</div>
							</div>
							<div class="row row-cols-1 row-cols-md-2">
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control" id="txtCorreo" placeholder=" " v-model="correo">
										<label for="floatingInput">Email</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control" id="txtCelular" placeholder=" " v-model="celular">
										<label for="floatingInput">Celular</label>
									</div>
								</div>
								<div class="col">
								<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="" placeholder=" " v-model="ciudad">
										<label for="floatingInput">Ciudad</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="" placeholder=" " v-model="direccion">
										<label for="floatingInput">Dirección</label>
									</div>
								</div>
							</div>
							
							<div class="row">
								<div class="col">
									<p><strong>Condiciones: </strong></p>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" id="chkPoliticas" v-model="politica">
										<label class="form-check-label" for="chkPoliticas">
										Acepto los <a class="text-decoration-none" href="https://grupoeuroandino.com/terminos-y-condiciones/" target="_blank">Términos y Condiciones Generales del Portal</a>
										</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" id="chkPrivacidad" v-model="privacidad">
										<label class="form-check-label" for="chkPrivacidad">
										Acepto las <a class="text-decoration-none" href="https://grupoeuroandino.com/politicas-de-privacidad/" target="_blank">Políticas de privacidad</a>
										</label>
									</div>
								</div>
								<p class="mt-2"><small>* Todos los campos son requeridos</small></p>
							</div>
							<div class="row">
								<div class="col">
									<p class="mt-2"><strong>Restricciones: </strong></p>
									<template v-for="(regla, index) in reglas">
											<div class="row row row-cols-auto g-3 my-1">
											<div class="col">
												<p class="me-1"><i class="icofont-circled-right"></i> {{regla.regla}}. <a href="#!" class="text-decoration-none" data-bs-toggle="modal" @click="indexRegla=index" data-bs-target="#modalDetalleReglas"><i class="icofont-plus"></i> Detalles</a></p>
											</div>
											<div class="col">
												<div class="btn-group" :role="'rules-group'+regla.id" >
													<input type="radio" class="btn-check" :name="'rules-group'+regla.id" :id="'btnradio'+regla.id+'1'" autocomplete="off">
													<label class="btn btn-outline-primary btn-sm" :for="'btnradio'+regla.id+'1'" @click="regla.respuesta='si'">Sí</label>
													<input type="radio" class="btn-check" :name="'rules-group'+regla.id" :id="'btnradio'+regla.id+'2'" autocomplete="off">
													<label class="btn btn-outline-primary btn-sm" :for="'btnradio'+regla.id+'2'" @click="regla.respuesta='no'">No</label>
												</div>
											</div>
										</div>
									</template>
									
								</div>
							</div>
						</div>
					</div>
					<div class="card p-2 mt-3">
						<div class="card-body">
							<p class="mb-0">Su Boleta de Venta Electrónica se generará con los datos ingresados previamente</p>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" value="" id="chkFactura" @click="cambiarEntreFactura()">
								<label class="form-check-label" for="chkFactura"> Yo deseo una factura </label>
							</div>
						</div>
						<div v-if="actiFactura==1">
							<div class="row">
								<div class="col-12 col-md-6">
									<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="txtNRuc" placeholder=" " v-model="nRuc">
										<label for="floatingInput">R.U.C.</label>
									</div>
								</div>
								<div class="col-12 col-md-6">
									<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="txtNRazon" placeholder=" " v-model="nRazon">
										<label for="floatingInput">Razón social</label>
									</div>
								</div>
								<div class="col-12 col-md-12">
									<div class="form-floating mb-3">
										<input type="text" class="form-control text-capitalize" id="txtNDireccion" placeholder=" " v-model="nDireccion">
										<label for="floatingInput">Dirección fiscal:</label>
									</div>
								</div>
							</div>
						</div>
					</div>
					<!-- <p class="mt-2 text-muted"><i class="icofont-ui-close"> </i> Anular ésta compra</p> -->

				</div>
				<div class="col-12 col-lg-4 my-1">
					<div class="card mb-3 d-none">
						<div class="card-body">
							<p class="fs-4 text-capitalize">Cambio de moneda</p>
							<p>Seleccione su moneda de preferencia</p>
							<div class="form-check">
								<input class="form-check-input" type="radio" name="rMoneda" id="rMoneda1" checked  @click="cambioMoneda('soles')">
								<label class="form-check-label" for="rMoneda1" @click="cambioMoneda('soles')">
									Soles (S/)
								</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="radio" name="rMoneda" id="rMoneda2" @click="cambioMoneda('dolares')">
								<label class="form-check-label" for="rMoneda2" @click="cambioMoneda('dolares')">
									USD Dolar ($)
								</label>
							</div>
						</div>
					</div>
					<div class="card">
						<div class="card-body text-muted">
							<h3>Resumen de Reserva</h3>
							<p class="fs-4 text-capitalize" id="pTour"><a :href="'https://grupoeuroandino.com/tours/'+url" class="text-decoration-none">{{nomTour.toLowerCase()}}</a></p>
							<p class="mb-0"><strong>Fecha de inicio:</strong> <span>{{empieza}}</span></p>
							<p class="mb-0"><strong>Hora:</strong> <span>A las {{formatoHora(hora)}}.</span></p>
							<p class="mb-0"><strong>País: </strong> <span>{{nombreNacionalidad}}</span></p>
							<p class="mb-0"><strong>Nacionalidad: </strong> <span>{{tipoNacionalidad}}</span></p>
							<p class="mb-0"><strong>{{ tipo == '2' ? 'Habitaciones' : 'Personas' }}</strong> </p>
							<div class="row">
								<div class="col-7">
									<p class="mb-0">
										<span v-if="tipo == '2'">{{adultos}} Hab. matrimonial, doble, familiar o triple</span>
										<span v-else-if="adultos==1">1 adulto</span>
										<span v-else>{{adultos}} adultos</span>
									</p>
								</div>
								<div class="col-5">
									<p class="mb-0" v-if="moneda == 'soles'">S/ {{formatearMonto(precAdultos)}}</p>
									<p class="mb-0" v-if="moneda == 'dolares'">$ {{formatearMonto(adulDolar)}}</p>
								</div>
							</div>
							<div class="row">
								<div class="col-7">
									<p class="mb-0">
										<span v-if="tipo == '2'">{{kids}} Hab. simple (1 persona por habitación)</span>
										<span v-else-if="kids==1">1 niño</span>
										<span v-else>{{kids}} niños</span>
									</p>
									<p class="gris fs-6 mb-0" v-if="tipo != '2'">(max. 10 años)</p>
								</div>
								<div class="col-5">
									<p class="mb-0" v-if="moneda == 'soles'">S/ {{formatearMonto(precMenores)}}</p>
									<p class="mb-0" v-if="moneda == 'dolares'">$ {{formatearMonto(ninDolar)}}</p>
								</div>
							</div>
							<div class="mb-2">
								<template v-if="!descuento">
									<label class="form-label mb-1 mt-2"><strong>Cupón de descuento</strong></label>
									<div class="input-group input-group-sm" v-if="!cupon">
										<input type="text" class="form-control text-uppercase" v-model="cuponCodigo" placeholder="Ej. AÑONUEVO27" @keyup.enter="aplicarCupon" :disabled="cuponCargando">
										<button class="btn btn-outline-primary" type="button" @click="aplicarCupon" :disabled="cuponCargando">
											<span v-if="cuponCargando" class="spinner-border spinner-border-sm me-1"></span>Aplicar
										</button>
									</div>
									<div v-if="cupon" class="d-flex justify-content-between align-items-center bg-success-subtle border border-success-subtle rounded px-2 py-1">
										<span class="text-success small fw-semibold"><i class="icofont-check-circled me-1"></i>Cupón disponible</span>
										<button type="button" class="btn btn-sm btn-outline-danger" @click="quitarCupon" title="Quitar cupón"><i class="icofont-close"></i></button>
									</div>
									<small class="text-danger d-block mt-1" v-if="cuponError">{{cuponError}}</small>
								</template>
								<p class="text-muted small mb-0" v-else>No puedes aplicar un cupón sobre otro descuento.</p>
							</div>
							<div class="row" v-if="cupon">
								<div class="col-7">
									<p class="mb-0 text-success"><strong>Descuento cupón:</strong> <span>{{cupon.nombre}}</span></p>
								</div>
								<div class="col-5">
									<p class="mb-0 text-success">{{cupon.tipo_descuento == 'porcentaje' ? Math.round(cupon.valor_descuento) + '% Off' : 'S/ ' + formatearMonto(aplicarDescuento(parseFloat(total)).monto)}}</p>
								</div>
							</div>
							<div class="row" v-if="descuento && !cupon && descuentoVigente">
								<div class="col-7">
									<p class="mb-0 gris">Precio anterior</p>
								</div>
								<div class="col-4">
									<p class="mb-0 gris">
										<span v-if="moneda == 'soles'" class="text-decoration-line-through">S/ {{formatearMonto(total)}}</span>
										<span v-if="moneda == 'dolares'" class="text-decoration-line-through">$ {{formatearMonto(totalDolar)}}</span>
									</p>
								</div>
							</div>
							<div class="row " id="divDscto" v-if="descuento && !cupon && (descuentoVigente || descuentoUmbral)">
								<div class="col-7">
									<p class="mb-0 text-success" ><strong> Descuento:</strong> <span>{{descuento.nombre_descuento}}</span></p>
								</div>
								<div class="col-5">
									<p class="mb-0 text-success" v-if="descuentoUmbral">{{descuentoUmbral.tipo=='umbral_porcentaje' ? Math.round(descuentoUmbral.valor)+'% Off' : 'S/ '+formatearMonto(descuentoUmbral.valor)}}</p>
									<p class="mb-0 text-success" v-else-if="descuento.tipo_descuento=='combo'">{{descuento.valor_descuento}}</p>
									<p class="mb-0 text-success" v-else-if="descuento.tipo_descuento=='porcentaje'">{{Math.round(descuento.valor_descuento)}}% Off</p>
									<p class="mb-0 text-success" v-else>S/ {{formatearMonto(aplicarDescuento(parseFloat(total)).monto)}}</p>
								</div>
							</div>
							<div class="row" v-if="descuento && !cupon && descuento.texto">
								<div class="col-12">
									
									<small class="d-block text-success" style="font-size:.7rem"><br/>{{descuento.texto}}</small>
								</div>
							</div>
							<div class="row row-cols-2">
								<div class="col-7">
									<p class="mb-0 fs-4"><strong>Total</strong></p>
								</div>
								<div class="col-4">
									<p class="mb-0 mt-auto" v-if="moneda == 'soles'">
										<span class="d-flex align-items-end"><span class="gris lh-lg me-2">S/</span> <strong class="fs-4">{{formatearMonto(precioFinalSoles)}}</strong></span>
									</p>
									<p class="mb-0 mt-auto" v-if="moneda == 'dolares'">
										<span class="d-flex align-items-end"><span class="gris lh-lg me-2">$</span> <strong class="fs-4">{{formatearMonto(precioFinalDolares)}}</strong></span>
									</p>
								</div>
							</div>
						</div>
					</div>
					<div class="d-grid gap-1 my-2">
						<button class="btn btn-outline-danger btn-lg" @click="finalizarCompra"><i class="icofont-check-circled"></i> Finalizar reserva</button>
					</div>
					<div>
						<img src="https://grupoeuroandino.com/wp-content/uploads/2022/06/83589178_2587722714818486_2444153424434954240_n.png" alt="" class="img-fluid">
					</div>
				</div>
			</div>
		</div>
		<div class="container" v-else>
			<p>Carrito vacío</p>
		</div>

		<div class="position-relative">
			<div class="toast-container position-absolute bottom-0 start-50 translate-middle-x p-3">
				<div class="toast align-items-center text-white bg-danger border-0" id="toastMal" role="alert" aria-live="assertive" aria-atomic="true">
					<div class="d-flex">
						<div class="toast-body">
							{{mensajeError}}
						</div>
						<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
					</div>
				</div>

				<div class="toast align-items-center text-white bg-success border-0" id="toastBien" role="alert" aria-live="assertive" aria-atomic="true">
					<div class="d-flex">
						<div class="toast-body">
							Gracias por su pedido
						</div>
						<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
					</div>
				</div>
			</div>
		</div>

		<div class="modal fade" tabindex="-1" id="modalPagar" data-bs-backdrop="static" data-bs-keyboard="false" >
			<div class="modal-dialog modal-sm">
				<div class="modal-content">
					
					<div class="modal-body">
						<div class="d-flex justify-content-between">
							<h5 class="modal-title">Pagar con tarjeta</h5>
						</div>
						<p>Complete su pago</p>

						<!--Hidden payment form -->
						<div id="paymentForm" class="kr-embedded" style="display:none">

							<!-- payment form fields -->
							<div class="kr-pan"></div>
							<div class="kr-expiry"></div>
							<div class="kr-security-code"></div>

							<!-- payment form submit button -->
							<button class="kr-payment-button"></button>

							<!-- error zone -->
							<div class="kr-form-error"></div>
						</div>



						<div class="d-flex justify-content-between">
						<button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancelar pedido</button>
						
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Modal para las reglas-->
		<div class="modal fade" id="modalDetalleReglas" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
			<div class="modal-dialog modal-sm">
				<div class="modal-content">
					<div class="modal-header">
						<h1 class="modal-title fs-5" id="exampleModalLabel">Descripción</h1>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<p v-if="indexRegla>=0">{{reglas[indexRegla].instrucciones}}</p>
					</div>
				</div>
			</div>
		</div>
	</div>
<!-- Producción -->
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<!-- Desarrollo -->
<!-- <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script> -->

<!-- JavaScript Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"></script>
<script src="https://grupoeuroandino.com/app/render/js/moment.min.js"></script>
<script src="https://grupoeuroandino.com/app/render/configuracion.js?v=1.0"></script>
<script src="https://grupoeuroandino.com/app/render/js/paises.js"></script>


<script>
	var toastMal, modalPagar;
	function decodificarRespuestaCupon(b64){
		const bin = atob(String(b64 || '').trim());
		const bytes = Uint8Array.from(bin, c => c.charCodeAt(0));
		const obj = JSON.parse(new TextDecoder('utf-8').decode(bytes));
		return Object.fromEntries(Object.entries(obj).reverse());
	}
	const app = Vue.createApp({
		data() {
			return {
				//servidor: 'http://localhost/appTours/api/',
				servidor: window.lugarApi, 
				carrito:null,
				idProducto:null, tipo:null, adultos:0, kids:0,
				nacionalidad:-1, comienza:null,
				nombres: '', apellidos: '', documento: '', correo: '', celular: '', 
				ciudad: '', direccion: '',
				politica: true, privacidad: true, mensajeError:'', hora:'',
				precAdultos:'', precMenores:'', total:'', nomTour:'', adultoNormal:0,menorNormal:0, idOrden:-1, actiFactura:3, //3boleta, 1 factura
				nRuc:'', nRazon:'', nDireccion:'', dolar:0, comision:0, totalDolar: 0, moneda:'soles', adulDolar:0, ninDolar:0, url:'', indexRegla:-1, descuento:null,
				cupon: null, cuponCodigo: '', cuponError: '', cuponCargando: false,
				reglas:[
					{id:1, regla: 'Restricciones Alimentarias', instrucciones:'Son limitaciones en la dieta de una persona, ya sea por motivos de salud, creencias religiosas, preferencias personales o alergias/intolerancias. Estas restricciones pueden implicar evitar ciertos alimentos o grupos de alimentos por completo, o simplemente reducir su consumo.', respuesta:'' },
					{id:2,regla:'Condición Médica', instrucciones:'Se refiere a cualquier estado de salud que se aparta de lo normal, ya sea una enfermedad, un trastorno o una lesión. Estas condiciones pueden ser agudas (de corta duración y severas) o crónicas (de larga duración), y afectar tanto la salud física como mental.', respuesta:'' },
					{id:3,regla:'Requerimientos Especiales', instrucciones:'Se refieren a las necesidades específicas y particulares que un cliente o usuario tiene al solicitar un servicio, más allá de los requisitos básicos. Estos requerimientos pueden abarcar aspectos como plazos de entrega, niveles de calidad, recursos específicos, o consideraciones técnicas, entre otros. En esencia, son las condiciones adicionales que se deben cumplir para que un servicio sea satisfactorio y cumpla con las expectativas del cliente.', respuesta:'' },
					{id:4,regla:'Autorización de Uso de Imagen Fotográfica, audio y/o video', instrucciones:'Es un documento legal que otorga permiso a una persona o entidad para utilizar la imagen, voz y/o grabaciones audiovisuales de otra persona. Este permiso suele ser necesario cuando se pretende utilizar la imagen de alguien con fines comerciales, publicitarios, o en cualquier contexto donde su imagen pueda ser difundida públicamente.', respuesta:'' },
				]
			}
		},
		async mounted() {

			const queryString = window.location.search;
			const urlParams = new URLSearchParams(queryString);
			this.idProducto = urlParams.get('id');
			this.tipo = urlParams.get('type');
			this.adultos = urlParams.get('adults');
			this.kids = urlParams.get('kids');
			this.nacionalidad = urlParams.get('nationality');
			this.empieza = urlParams.get('start');
			this.horario = urlParams.get('horario');

			toastMal = new bootstrap.Toast(document.getElementById('toastMal'));
			toastBien = new bootstrap.Toast(document.getElementById('toastBien'));
			modalPagar = new bootstrap.Modal(document.getElementById('modalPagar'));

			const serv = await fetch(this.servidor + "verDolar.php")
			let espera = await serv.json()
			this.dolar = parseFloat(espera[0].contenido)
			this.comision = parseFloat(espera[1].contenido)

			if(this.idProducto!=null){
				this.verificarItemCarrito();
			}
			this.carrito = JSON.parse(localStorage.getItem('carrito'));
			if(this.carrito == null){ 
				this.carrito=[];
			 }else{
				let resol = this.carrito.findIndex( item => item.idProducto == this.idProducto)
				if(resol>=0){
					this.carrito.splice(resol,1)
				}
			}

			this.carrito.push({
				idProducto: this.idProducto,
				tipo: this.tipo,
				adultos: this.adultos,
				kids: this.kids,
				nacionalidad: this.nacionalidad,
				empieza: this.empieza,
				horario: this.horario
			});
			localStorage.setItem('carrito', JSON.stringify(this.carrito))
			
 			/*this.carrito.push({dato:1, data2:2})
			localStorage.setItem('carrito', JSON.stringify(this.carrito)) 
			console.log(localStorage.getItem('carrito'));*/
		},
		methods:{
			async verificarItemCarrito(){
				var datos = new FormData();
				datos.append('id', this.idProducto)
				datos.append('adultos', this.adultos)
				datos.append('kids', this.kids)
				datos.append('nacionalidad', this.nacionalidad)
				datos.append('horario', this.horario)
				
				//la consulta entrega precio, en base a la nacionalidad y la hora de inicio
				const resp = await fetch(this.servidor + "verificarItemCarrito.php", {
					method: 'POST', body: datos
				});
				let espera = await resp.json();
				this.nomTour = espera.nombre;
				this.url = espera.url
				this.hora = espera.hora;
				this.precAdultos = espera.adultos;
				this.precMenores = espera.menores;
				this.anterior = espera.total;
				this.total = espera.total;
				this.adultoNormal = espera.adultoNormal;
				this.menorNormal = espera.menorNormal;
				this.descuento = (espera.descuento && this.diaDescuentoValido(espera.descuento)) ? espera.descuento : null;

				const queryString = window.location.search;
				const urlParams = new URLSearchParams(queryString);
				if(urlParams.get('nationality') == 140) this.cambioMoneda('soles')
				else this.cambioMoneda('dolares')
				
				//console.log( espera );

			},
			verificarCampos(){
				if(this.nombres==''){ this.mensajeError='Falta completar sus nombres';  toastMal.show(); return false; }
				if(this.apellidos==''){ this.mensajeError='Falta completar sus apellidos';  toastMal.show(); return false; }
				if(this.documento==''){ this.mensajeError='Falta completar su documento de identidad';  toastMal.show(); return false; }
				if(this.correo==''){ this.mensajeError='Falta completar su e-mail';  toastMal.show(); return false; }
				if(this.celular==''){ this.mensajeError='Falta completar su celular';  toastMal.show(); return false; }
				if(this.ciudad==''){ this.mensajeError='Falta completar su ciudad';  toastMal.show(); return false; }
				if(this.direccion==''){ this.mensajeError='Falta completar su dirección';  toastMal.show(); return false; }
				if(!document.getElementById('chkPoliticas').checked){ this.mensajeError='Debe aceptar los Términos y condiciones';  toastMal.show(); return false; }
				if(!document.getElementById('chkPrivacidad').checked){ this.mensajeError='Debe aceptar las Políticas de privacidad';  toastMal.show(); return false; }
				if(document.getElementById('chkFactura').checked){ 
					if( this.nRuc =='' || this.nRuc.length!=11 ){ this.mensajeError='Falta completar su RUC o está erróneo';  toastMal.show(); return false;  }
					else if( this.nRazon =='' ){ this.mensajeError='Falta completar su razón social';  toastMal.show(); return false;  }
					else if( this.nDireccion =='' ){ this.mensajeError='Falta completar su dirección fiscal';  toastMal.show(); return false;  }
					else{ return true;}
				 }

				 let validacionReglas = true;

				 this.reglas.forEach(regla => {
					if(regla.respuesta == ''){
						this.mensajeError='Debe rellenar todos las restricciones';  toastMal.show();
						validacionReglas = false
						return false;
					}
				 });

				return validacionReglas;
			},
			async aplicarCupon(){
				this.cuponError = '';
				const codigo = (this.cuponCodigo || '').replace(/\s+/g, '').toUpperCase();
				if (codigo === '') {
					this.cuponError = 'Ingresa un código de cupón.';
					return;
				}
				if (this.descuento) {
					this.cuponError = 'No puedes aplicar un cupón sobre otro descuento.';
					return;
				}
				this.cuponCargando = true;
				try {
					const datos = new FormData();
					datos.append('pedir', 'validar');
					datos.append('codigo', codigo);
					datos.append('user_id', localStorage.getItem('user_id') || 0);
					datos.append('correo', this.correo || '');
					datos.append('dni', this.documento || '');
					datos.append('id_producto', this.idProducto || '');
					const resp = await fetch(this.servidor + 'Cupones.php', { method: 'POST', body: datos });
					const texto = await resp.text();
					let resultado;
					try {
						resultado = decodificarRespuestaCupon(texto);
					} catch (error) {
						throw new Error('Respuesta inválida del servidor');
					}
					if (resultado && resultado.habilitado && resultado.cupon) {
						this.cupon = resultado.cupon;
						this.cuponCodigo = resultado.cupon.codigo || codigo;
						this.cuponError = '';
					} else {
						this.cupon = null;
						this.cuponError = (resultado && resultado.error) ? resultado.error : 'No se pudo aplicar el cupón.';
					}
				} catch (error) {
					this.cupon = null;
					this.cuponError = 'Error de conexión al validar el cupón.';
				} finally {
					this.cuponCargando = false;
				}
			},
			quitarCupon(){
				this.cupon = null;
				this.cuponCodigo = '';
				this.cuponError = '';
			},
			finalizarCompra(){
				//this.crearToken();}
				if(this.verificarCampos()){
					console.log( 'comenzar a guardar' );
					let datos = new FormData();
					datos.append('nombres', this.nombres)
					datos.append('apellidos', this.apellidos)
					datos.append('tipoDocumento', document.getElementById('floDni').value)
					datos.append('documento', this.documento)
					datos.append('correo', this.correo)
					datos.append('celular', this.celular)
					datos.append('ciudad', this.ciudad)
					datos.append('direccion', this.direccion)
					
					datos.append('id', this.idProducto)
					datos.append('adultos', this.adultos)
					datos.append('kids', this.kids)
					datos.append('nacionalidad', this.nacionalidad)
					datos.append('adultoNormal', this.adultoNormal)
					datos.append('menorNormal', this.menorNormal)
					datos.append('user_id', localStorage.getItem('user_id') || 0)
					let descuentoPedido = 0;
					let tipoDescuentoPedido = 'monto';
					if (this.cupon) {
						if ((this.cupon.tipo_descuento ?? '').toString().toLowerCase() === 'porcentaje') {
							descuentoPedido = parseFloat(this.cupon.valor_descuento) || 0;
							tipoDescuentoPedido = 'porcentaje';
						} else {
							descuentoPedido = this.aplicarDescuento(parseFloat(this.total)).monto.toFixed(2);
							tipoDescuentoPedido = 'monto';
						}
					} else if (this.descuento && this.descuentoVigente) {
						if (this.descuentoUmbral) {
							descuentoPedido = this.descuentoUmbral.valor;
							tipoDescuentoPedido = this.descuentoUmbral.tipo === 'umbral_porcentaje' ? 'porcentaje' : 'monto';
						} else if ((this.descuento.tipo_descuento ?? '') === 'combo') {
							// El combo (ej. "2x1") recalcula el total en precioFinalSoles:
							// se guarda el monto descontado en soles, porque pedidos.descuento
							// es DECIMAL y no admite el texto "2x1"
							descuentoPedido = this.aplicarDescuento(parseFloat(this.total)).monto.toFixed(2);
							tipoDescuentoPedido = 'combo';
						} else {
							descuentoPedido = this.descuento.valor_descuento ?? 0;
							tipoDescuentoPedido = this.descuento.tipo_descuento ?? 'monto';
						}
					}
					datos.append('descuento', descuentoPedido)
					datos.append('tipo_descuento', tipoDescuentoPedido)
					datos.append('cupon_codigo', this.cupon ? (this.cupon.codigo || '') : '')
					datos.append('total', this.precioFinalSoles )
					datos.append('moneda', 1)//falta habilitar izipay
					datos.append('titulo', this.nomTour)
					datos.append('empieza', moment(this.empieza, 'DD/MM/YYYY').format('YYYY-MM-DD'))
					
					//datos de factura o boleta
					datos.append('tipoComprobante', this.actiFactura)
					datos.append('nRuc', this.nRuc)
					datos.append('nRazon', this.nRazon)
					datos.append('nDireccion', this.nDireccion)

					let respServer = fetch(this.servidor+'guardarPedido.php', {
						method:'POST', body:datos
					})
					.then(respo => { 
						return respo.text().then(texto=>{
							const idOrden = parseInt(texto);
							if( !isNaN(idOrden) && idOrden > 0 ){
								this.idOrden=idOrden;
								toastBien.show();
								this.crearToken();
								//goToThanks();
							} else {
								this.mensajeError = texto || 'No se pudo guardar el pedido';
								toastMal.show();
							}
						})
					 })
					//console.log( await respServer.text() );
				}
			},
			async crearToken(){
				let datos = new FormData()
				if( this.moneda == 'soles')
					datos.append('monto', this.precioFinalSoles *100)
				else{
					let mDolar = Math.round(this.precioFinalSoles *(1+this.comision/100),1)*100 //La entrega es en decimales grandes
					datos.append('monto', mDolar)
					console.log('quemMonto',mDolar)
				}
				
				datos.append('correo', 'ejemplo1@hotmail.com')
				datos.append('id', this.idOrden);

				let respIzi = await fetch('https://grupoeuroandino.com/app/render/token.php',{
					method:'POST', body: datos
				})
				.then(respuesta =>{
					respuesta.text().then(letra  =>{
						console.log(letra)
						//document.getElementsByClassName('kr-embedded')[0].setAttribute('kr-form-token', letra)
						displayPaymentForm(letra)
					})
				})
				//onCheckout()
				modalPagar.show();
			},
			cambiarEntreFactura(){
				if(!document.getElementById('chkFactura').checked){ //boleta
					this.actiFactura = 3;
				}
				if(document.getElementById('chkFactura').checked){ //factura
					this.actiFactura = 1;
				}
			},
			async buscarReniec(){
				if( document.getElementById('floDni').value == '1' && this.documento.length==8)
					if(event.keyCode==13){
						let datos = new FormData()
						datos.append('ruc', this.documento)
						const serv = await fetch('https://grupoeuroandino.com/app/facturador/php/dataSunat.php',{
							method:'POST', body:datos
						})
						const resp = await serv.json()
						this.nombres = resp.nombres
						this.apellidos = resp.paterno +' '+resp.materno
					}
			},
			async cambioMoneda(moneda){
				this.moneda = moneda
				this.adulDolar = (this.precAdultos/this.dolar)*(1+this.comision/100)
				this.ninDolar = (this.precMenores/this.dolar)*(1+this.comision/100)
				this.totalDolar = (this.total/this.dolar)*(1+this.comision/100)

			},
			formatoHora(horita){
				let nuevo = moment(horita, 'HH:mm')
				return nuevo.format('hh:mm a')
			},
			formatearMonto(valor) {
				const monto = parseFloat(valor);
				return Number.isFinite(monto) ? monto.toFixed(2) : '0.00';
			},
			diaDescuentoValido(descuento) {
				if (!descuento) return false;
				let dias = descuento.dias;
				if (dias === null || dias === undefined) return true;
				if (typeof dias === 'string') {
					try { dias = JSON.parse(dias); } catch (error) { dias = String(dias).split(','); }
				}
				if (!Array.isArray(dias)) return true;
				dias = dias.map(dia => parseInt(dia, 10)).filter(dia => dia >= 1 && dia <= 7);
				if (dias.length === 0) return true;
				if (!this.empieza) return false;
				const fecha = moment(this.empieza, ['DD/MM/YYYY', 'YYYY-MM-DD'], true);
				if (!fecha.isValid()) return false;
				return dias.includes(fecha.isoWeekday());
			},
			// Aplica el descuento vigente a un total en soles. Devuelve el total
			// final y el monto descontado (para guardar el pedido). El combo
			// (ej. "2x1") no resta un monto: recalcula el total por grupos de
			// personas (grupos completos pagan "pagar" plazas, el resto paga completo).
			aplicarDescuento(total) {
				let totalFinal = total;
				let descuentoAplicado = 0;
				if (this.cupon != null) {
					const tipoCupon = (this.cupon.tipo_descuento ?? '').toString().toLowerCase();
					const valorCupon = parseFloat(this.cupon.valor_descuento) || 0;
					if (tipoCupon == 'porcentaje') {
						descuentoAplicado = (totalFinal * valorCupon) / 100;
						totalFinal -= descuentoAplicado;
					} else if (tipoCupon == 'monto') {
						descuentoAplicado = Math.min(valorCupon, totalFinal);
						totalFinal -= descuentoAplicado;
					}
					if (totalFinal < 0) totalFinal = 0;
					return { total: totalFinal, monto: descuentoAplicado };
				}
				if (this.descuento != null && this.descuentoVigente) {
					const tipo = (this.descuento.tipo_descuento ?? '').toString().toLowerCase();
					if (tipo == 'monto') {
						descuentoAplicado = parseFloat(this.descuento.valor_descuento);
						totalFinal -= descuentoAplicado;
					} else if (tipo == 'porcentaje') {
						descuentoAplicado = (totalFinal * parseFloat(this.descuento.valor_descuento)) / 100;
						totalFinal -= descuentoAplicado;
					} else if (tipo == 'umbral_monto') {
						descuentoAplicado = this.descuentoUmbral.valor;
						totalFinal -= descuentoAplicado;
					} else if (tipo == 'umbral_porcentaje') {
						descuentoAplicado = (totalFinal * this.descuentoUmbral.valor) / 100;
						totalFinal -= descuentoAplicado;
					} else if (tipo == 'combo') {
						const numero_personas = parseInt(this.adultos) + parseInt(this.kids);

						// Parsear "3x2" -> { comprar: 3, pagar: 2 }
						const [comprar, pagar] = this.descuento.valor_descuento.split('x').map(Number);
						const n = parseInt(numero_personas) || 1;

						const gruposCompletos = Math.floor(n / comprar);
						const restantes = n % comprar;

						// Precio por persona (del total original)
						const precioPorPersona = totalFinal / n;

						// Total a pagar según el combo
						totalFinal = (gruposCompletos * pagar * precioPorPersona) + (restantes * precioPorPersona);

						// Descuento aplicado
						descuentoAplicado = (total - totalFinal);
					}
				}
				return { total: totalFinal, monto: descuentoAplicado };
			}
		},
		computed:{
			nombreNacionalidad() {
				if (typeof PAISES_DATA === 'undefined') return '';
				const pais = PAISES_DATA.find(item => parseInt(item.id) === parseInt(this.nacionalidad));
				return pais ? pais.pais : '';
			},
			tipoNacionalidad() {
				return parseInt(this.nacionalidad) === 140 ? 'Peruana' : 'Extranjera';
			},
			descuentoUmbral() {
				if (!this.descuento) return null
				const tipo = (this.descuento.tipo_descuento ?? '').toString().trim().toLowerCase()
				if (tipo !== 'umbral_monto' && tipo !== 'umbral_porcentaje') return null
				let partes = []
				try { partes = JSON.parse(this.descuento.valor_descuento) } catch (error) { partes = [] }
				if (!Array.isArray(partes) || partes.length < 2) return null
				return { tipo: tipo, minimo: parseFloat(partes[0]) || 0, valor: parseFloat(partes[1]) || 0 }
			},
			descuentoVigente() {
				if (!this.descuento) return false
				if (!this.diaDescuentoValido(this.descuento)) return false
				if (this.descuentoUmbral) return parseFloat(this.total) >= this.descuentoUmbral.minimo
				return true
			},
			precioFinalSoles() {
				return this.aplicarDescuento(parseFloat(this.total)).total;
			},
			precioFinalDolares(){
				let totalFinalDolar = parseFloat(this.totalDolar);
				if (this.cupon != null) {
					const tipoCupon = (this.cupon.tipo_descuento ?? '').toString().toLowerCase();
					const valorCupon = parseFloat(this.cupon.valor_descuento) || 0;
					if (tipoCupon == 'porcentaje') {
						totalFinalDolar -= (totalFinalDolar * valorCupon) / 100;
					} else if (tipoCupon == 'monto') {
						totalFinalDolar -= valorCupon / this.dolar;
					}
					if (totalFinalDolar < 0) totalFinalDolar = 0;
					return totalFinalDolar;
				}
				if (this.descuento != null && this.descuentoVigente) {
					const tipo = (this.descuento.tipo_descuento ?? '').toString().toLowerCase();
					if (tipo == 'monto') {
						totalFinalDolar -= parseFloat(this.descuento.valor_descuento) / this.dolar;
					} else if (tipo == 'porcentaje') {
						totalFinalDolar -= (totalFinalDolar * parseFloat(this.descuento.valor_descuento)) / 100;
					} else if (tipo == 'umbral_monto') {
						totalFinalDolar -= this.descuentoUmbral.valor / this.dolar;
					} else if (tipo == 'umbral_porcentaje') {
						totalFinalDolar -= (totalFinalDolar * this.descuentoUmbral.valor) / 100;
					} else if (tipo == 'combo') {
						let numero_personas = parseInt(this.adultos) + parseInt(this.kids)
						let totalOriginal = totalFinalDolar

						// Parsear "3x2" -> { comprar: 3, pagar: 2 }
						const [comprar, pagar] = this.descuento.valor_descuento.split('x').map(Number);
						const n = parseInt(numero_personas) || 1;
						
						// Fórmula: totalFinal = (3n/2) + (n%3)
						// donde "comprar" es el 3 y "pagar" es el 2
						const gruposCompletos = Math.floor(n / comprar);
						const restantes = n % comprar;
						
						// Precio por persona (del total original)
						const precioPorPersona = totalFinalDolar / n;
						
						// Total a pagar según el combo
						totalFinalDolar = (gruposCompletos * pagar * precioPorPersona) + (restantes * precioPorPersona);
						
						// Descuento aplicado
					}
					
				}
				return totalFinalDolar;
			}
		}
	}).mount('#app');

	window.vueApp = app;

	function displayPaymentForm(formToken){
		// Show the payment form
		document.getElementById('paymentForm').style.display = 'block';

		// recupera datos desde el tocken generado con anterioridad
		KR.setFormToken(formToken);

		// Agrega un Listener (evento de escucha) cuando algún pago se haya realizado, sea bueno o mano para evaluarlo luego
		KR.onSubmit(onPaid);
		
	}
	
	function onPaid(event) {
		if (event.clientAnswer.orderStatus === "PAID") {
			
			goToThanks();
			// Remove the payment form
			KR.removeForms();

			// Show success message
			document.getElementById("paymentSuccessful").style.display = "block";
		
		} else {
			// Show error message to the user
			alert("Payment failed !");
		}
	}
	
	function goToThanks(){
		let resol = app.carrito.findIndex( item => item.idProducto == app.idProducto)
		if(resol>=0){
			app.carrito.splice(resol,1)
		}
		localStorage.setItem('carrito', JSON.stringify(app.carrito))

		//console.log('empeiza a redirigir')
		var url = 'https://grupoeuroandino.com/gracias';
		var form = $('<form action="' + url + '" method="post">' +
			'<input type="text" name="id" value="' + app.idOrden + '" />' +
			'</form>');
		$('body').append(form);
		form.submit();
	}

	window.addEventListener('beforeunload', function (e) {
    // Mostrar diálogo de confirmación
    e.preventDefault();
    e.returnValue = '';
    
    // Opcional: Enviar datos al servidor
    enviarDatosDesconexion();
	});

	function enviarDatosDesconexion() {
		console.log('enviando')
    // Usar navigator.sendBeacon para enviar datos de forma confiable
		if(!document.getElementById('txtCelular').value) return false;

    const datos = {
        nombre: document.getElementById('txtApellidos').value + ' ' + document.getElementById('txtNombres').value,
        celular: document.getElementById('txtCelular').value,
        dni: document.getElementById('txtDNI').value,
        correo: document.getElementById('txtCorreo').value,
        tour: document.getElementById('pTour').innerText,

    };
    
    navigator.sendBeacon('https://grupoeuroandino.com/app/api/correoSalida.php', JSON.stringify(datos));
}
	
	
</script>
</body>
</html>