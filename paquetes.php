<?php
if(!isset($_COOKIE['ckUsuario'])){ header("Location: index.html");die(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Panel de paguetes - Grupo Euro-Andino</title>
	<link rel="icon" type="image/png" href="https://grupoeuroandino.com/wp-content/uploads/2023/07/cropped-Grupo-Euro-Andino-favicon.png">

	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	<link rel="stylesheet" href="icofont/icofont.min.css">
	<link rel="stylesheet" href="css/bootstrap-datepicker.min.css">
	<link rel="stylesheet" href="css/quill.bubble.css">
	<link rel="stylesheet" href="css/quill.snow.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
</head>
<body>
	<style>
		.bg-success {background-color: #00b749!important;}
		.toast-container{z-index: 1046;}
		tr{cursor: pointer;}
		p{margin-bottom: 0;}
		.bootstrap-select .dropdown-toggle{
			padding-top: 1.625rem;
    	padding-bottom: 0.625rem;
			
	    line-height: 1.25;
			display: block;
	    width: 100%;
	    padding: 0.375rem 2.25rem 0.375rem 0.75rem;
	    -moz-padding-start: calc(0.75rem - 3px);
	    font-size: 1rem;
	    font-weight: 400;
	    line-height: 1.5;
	    color: #212529;
	    background-color: #fff;
	    background-repeat: no-repeat;
	    background-position: right 0.75rem center;
	    background-size: 16px 12px;
	    border: 1px solid #ced4da;
	    border-radius: 0.25rem;
	    transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out;
	    -webkit-appearance: none;
	    -moz-appearance: none;
	    appearance: none;
		}
		.sltPicker .bootstrap-select{
			width: 100%!important;
		}
		#divFotografias label{font-size: 0.9rem;}
	</style>
	<?php include "nav.php";?>

	<div id="app">
		<div class="container">
			<div class="row ">
				<div class="col-8">
					<p class="fs-1">Paquetes turísticos</p>
				</div>
				<div class="col-4 d-flex align-items-center">
					<button class="btn btn-outline-success ms-2" @click="nuevoTourSimple()"><i class="icofont-list"></i> Crear Paquete turístico</button>
					<!-- <button class="btn btn-outline-success ms-2" @click="verTours()"><i class="icofont-list"></i> pedir datos</button> -->
				</div>
			</div>
			<!-- antiguo panel vertical -->
			
		</div>
		<div class="container-fluid px-3" >
			<div class="row">
				<div class="col-12 col-md-4 col-lg-2">
					<div class="row">
						<div class="col-12 ">
							<label for="" class="form-label"><i class="icofont-filter"></i> Filtrar por título</label>
							<div class="input-group mb-3">
								<input type="text" name="" id="txtFiltro" ref="txtFiltro" class="form-control" placeholder="Buscar" @keyup.enter="buscarProducto()">
								<button class="btn btn-outline-secondary" type="button" @click="buscarProducto()"><i class="icofont-search"></i> Buscar</button>
							</div>
						</div>
						<div class="col-12 d-none">
							<label for="" class="form-label"><i class="icofont-filter"></i> Ciudad</label>
							<div class="mb-3">
								<input type="text" name="" id="txtFiltroCiudad" ref="txtFiltroCiudad" class="form-control" placeholder="Buscar por ciudad" @keyup.enter="buscarProducto()">
							</div>
						</div>
						<div class="col-12 ">
							<label for="" class="form-label"><i class="icofont-filter"></i> Departamentos</label>
							<select class="form-select" v-model="idDepartamento" @change="buscarProducto('departamentos')">
								<option value="-1">Todos</option>
								<option v-for="(departamento, index) in departamentos" :value="index">{{departamento}}</option>
							</select>
						</div>
						<div class="col-12 mt-3" v-if="idDepartamento > -1">
							<label for="" class="form-label"><i class="icofont-filter"></i> Ciudades</label>
							<div v-if="listadoCiudades.length == 0" class="text-muted small">Sin ciudades</div>
							<div class="list-group list-group-flush" v-else>
								<a href="#" class="list-group-item list-group-item-action" :class="{ active: ciudadSeleccionada == ciudad }" v-for="ciudad in listadoCiudades" :key="ciudad" @click.prevent="seleccionarCiudad(ciudad)">
									<i class="icofont-rounded-right"></i> {{ciudad}}
								</a>
							</div>
						</div>
					</div>
				</div>
				<div class="col col-md">
					<table class="table table-hover">
						<thead>
							<tr>
								<th>N°</th>
								<th>Título</th>
								<th class="d-none">Precio Perú</th>
								<th class="d-none">Precio Ext.</th>
								<th></th>
								<th></th>
								<th class="d-none">Fechas</th>
								<th><i class="icofont-eye-alt"></i></th>
							</tr>
						</thead>
						<tbody>
							<tr v-if="variosTours.length == 0">
								<td colspan=5>No hay paquetes</td>
							</tr>
							<tr v-else v-for="(vTour, index) in variosTours" :data-id="todosTours[index].id">
								<td @click="cargarPanel(todosTours[index].id, index)">{{index+1}}</td>
								<td @click="cargarPanel(todosTours[index].id, index)" class="">{{vTour.nombre}} </td>
								<td @click.stop="tourActivo = vTour; idGlobal = todosTours[index].id; ">
									<span class="text-primary" v-if="esVisible(index)=='1'" @click.stop="verDescuentos(index)" title="Ver descuentos"><i class="icofont-sale-discount"></i></span>
								</td>
								<td @click.stop="abrirLink(index)">
									<span class="text-primary" v-if="esVisible(index)=='1'" @click.stop="abrirLink(index)" title="Abrir link"><i class="icofont-external-link"></i></span>
								</td>					
								<td @click.stop="clonar(index)">
									<span class="text-success" title="Clonar"><i class="icofont-copy"></i></span>
								</td>
								<td class="d-none" @click="cargarPanel(todosTours[index].id, index)">{{parseFloat(vTour.peruanos.adultos).toFixed(2)}}</td>
								<td class="d-none" @click="cargarPanel(todosTours[index].id, index)">{{parseFloat(vTour.extranjeros.adultos).toFixed(2)}}</td>
								<td class="d-none">
									<button data-bs-toggle="offcanvas" data-bs-target="#offFechas" class="btn btn-sm btn-outline-secondary" @click.prevent="idGlobal=todosTours[index].id;tourActivo =JSON.parse(todosTours[index].contenido)"><span v-if="vTour.fechas">{{vTour.fechas.length}}</span> <span v-else>0</span></button>
								</td>
								<td >
									<div class="form-check form-switch">
										<input class="form-check-input" type="checkbox" role="switch" :id="'chkVisible'+index+1" @click="idGlobal =todosTours[index].id; hacerVisible($event)" :checked="todosTours[index].visible=='1'">
										<label v-if="todosTours[index].visible=='1'" class="form-check-label text-primary" :for="'chkVisible'+index+1"><i class="icofont-eye-alt"></i> Publicado</label>
										<label v-else class="form-check-label " :for="'chkVisible'+index+1"><i class="icofont-eye-blocked"></i> No publicado</label>
									</div>
									<div class="d-none">
										<span class="text-primary" v-if="esVisible(index)=='1'"><i class="icofont-check"></i></span>
										<span class="text-danger" v-else><i class="icofont-close"></i></span>
									</div>
								</td>
								<td @click.stop="eliminarTour(index)"><span class="text-danger"><i class="icofont-ui-delete"></i></span></td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<div class="modal fade" id="modalNuevo" data-bs-backdrop="static" tabindex="-1">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-body">
							<div class="d-flex justify-content-between mb-3">
								<h5 v-if="!activarEditar" class="modal-title">Nuevo anuncio: Paquete turístico</h5>
								<h5 v-else class="modal-title">Editar anuncio: Paquete turístico</h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="form-floating mb-3">
								<input type="text" class="form-control" id="floNombre" placeholder=" " autocomplete="off" v-model="tour.nombre" @input="crearURL()" @blur="crearURL()">
								<label for="floNombre">Nombre del paquete turístico</label>
							</div>
							<div class="form-floating mb-3" >
								<input type="text" class="form-control" id="floURL" placeholder=" " autocomplete="off" v-model="tour.url" readonly title="Se genera automáticamente desde el nombre">
								<label for="floURL">URL del tour</label>
							</div>
							<p class="mb-0">Precio normal:</p>
							<div class="row">
								<div class="col">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floOferta" placeholder=" " autocomplete="off" v-model="tour.oferta">
										<label for="floNombre">Normal</label>
									</div>
								</div>
							</div>
							<p class="mb-0">Precio para Peruanos:</p>
							<div class="row ">
								<div class="col-12">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floNombre" placeholder=" " autocomplete="off" v-model="tour.peruanos.adultos">
										<label for="floNombre">Hab. matrimonial, doble ó triple</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floNombre" placeholder=" " autocomplete="off" v-model="tour.peruanos.kids">
										<label for="floNombre">Hab. simple (1 persona por habitación)</label>
									</div>
								</div>
							</div>
							<p class="mb-0">Precio para Extranjeros:</p>
							<div class="row ">
								<div class="col-12">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floNombre" placeholder=" " autocomplete="off" v-model="tour.extranjeros.adultos">
										<label for="floNombre">Hab. matrimonial, doble ó triple</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floNombre" placeholder=" " autocomplete="off" v-model="tour.extranjeros.kids">
										<label for="floNombre">Hab. simple (1 persona por habitación)</label>
									</div>
								</div>
							</div>
							<div class="form-floating mb-3">
								<input type="number" class="form-control" id="floCupos" placeholder=" " max="250" min="1" autocomplete="off" v-model="tour.cupos">
								<label for="floCupos">Cupos disponibles</label>
							</div>
		
							<div class="row">
								<div class="col">
									<div class="form-floating mb-3">
										<select class="form-select" id="floatingSelect" aria-label="Floating label select example" v-model="tour.duracion.dias">
											<option v-for="dia in duracion" :value="dia.clave">{{dia.valor}}</option>
										</select>
										<label for="floatingSelect">Días</label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
									<select class="form-select" id="floatingSelect" aria-label="Floating label select example" v-model="tour.duracion.noches">
											<option v-for="noche in duracionNoches" :value="noche.clave">{{noche.valor}}</option>
										</select>
										<label for="floatingSelect">Noches</label>
									</div>
								</div>
							</div>
							<div class="form-floating mb-3">
								<input type="time" class="form-control" id="floHora" placeholder=" " autocomplete="off" value="14:15" v-model="tour.hora">
								<label for="floHora">Hora de inicio</label>
							</div>
							<p class="mb-0">Reglas de compra</p>
							<div class="row">
								<div class="col-6">
									<div class="form-floating mb-3">
										<select class="form-select" id="floatingSelect" aria-label="Floating label select example" v-model="tour.anticipacion">
											<option v-for="dia in anticipacion" :value="dia.clave">{{dia.valor}}</option>
										</select>
										<label for="floatingSelect">Anticipación</label>
									</div>
								</div>
								<div class="col-6" v-if="tour.anticipacion == '1'">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floCupos" placeholder=" " max="23" min="1" autocomplete="off" value="0" v-model="tour.antes">
										<label for="floCupos">Horas antes</label>
									</div>
								</div>
								<div class="col-6">
									<div class="form-floating mb-3">
										<input type="number" class="form-control" id="floCupos" placeholder=" " max="250" min="1" autocomplete="off" value="1" v-model="tour.minimo">
										<label for="floCupos">Mínimo viajeros</label>
									</div>
								</div>
							</div>
							<div class="form-floating mb-3">
								<select class="form-select" id="floatingSelect" aria-label="Floating label select example" v-model="tour.transporte">
									<option value="3">Ninguno</option>
									<option value="4">Acuático</option>
									<option value="2">Aéreo</option>
									<option value="1">Terrestre</option>
								</select>
								<label for="floatingSelect">Tipo de transporte</label>
							</div>
							<div class="form-floating mb-3" v-if="tour.transporte!=3">
								<select class="form-select text-capitalize" id="floatingSelect" aria-label="Floating label select example" v-model="tour.idTransporte">
									<template v-for="transporte in transportes" :key="transporte.id">
										<option class="text-capitalize" v-if="transporte.idTransporte == tour.transporte" :value="transporte.id">{{transporte.transporte}}</option>
									</template>
								</select>
								<label for="floatingSelect">Sub Tipo de transporte</label>
							</div>
							<div class="form-floating mb-3">
								<select class="form-select" id="floatingSelect" aria-label="Floating label select example" v-model="tour.alojamiento">
									<option v-for="alojamiento in alojamientos" :value="alojamiento.id">{{alojamiento.alojamiento}}</option>
								</select>
								<label for="floatingSelect">Tipo de alojamiento</label>
							</div>
							<div class="row">
								<div class="col">
									<div class="form-floating mb-3">
										<input type="text" class="form-control" id="floDestino" placeholder=" " max="250" min="1" autocomplete="off" v-model="tour.destino">
										<label for="floDestino">Ciudad <em style="font-size: 0.7rem">Ejm: Lima</em></label>
									</div>
								</div>
								<div class="col">
									<div class="form-floating mb-3">
									<select class="form-select" id="floatingSelect" aria-label="Floating label select example" v-model="tour.departamento">
										<option v-for="(depa, index) in departamentos" :value="index">{{depa}}</option>
									</select>
									<label for="floatingSelect">Departamento</label>
								</div>
								</div>
							</div>
							<!-- <div class="form-floating mb-3">
								<input type="text" class="form-control" id="floDestino" placeholder=" " autocomplete="off" v-model="tour.actividad">
								<label for="floDestino">Actividades</label>
							</div> -->
							<div class=" mb-3">
								<label for="floDestino">Actividades</label>
								<div class="sltPicker">
									<select class="selectpicker" id="sltActividad2" data-live-search="true" multiple data-max-options="3">
										<option v-for="nActividad in actividades2" :key="nActividad.id" :value="nActividad.id">{{nActividad.concepto}}</option>
									</select>
								</div>
							</div>
							<!-- <div class="form-floating mb-3">
								<input type="text" class="form-control" id="floDestino" placeholder=" "autocomplete="off" v-model="tour.categoria">
								<label for="floDestino">Categoría</label>
							</div> -->
							<div class=" mb-3">
								<label for="floDestino">Categorías</label>
								<div class="sltPicker">
									<select class="selectpicker" id="sltCategoria2" data-live-search="true" multiple data-max-options="3">
										<option v-for="nCategoria in categorias2" :key="nCategoria.id" :value="nCategoria.id">{{nCategoria.concepto}}</option>
									</select>
								</div>
							</div>
							<div class=" mb-3">
								<label for="floDestino">Días de atención</label>
								<div class="sltPicker">
									<select class="selectpicker " id="sltDias" data-live-search="true" multiple data-max-options="7" >
										<option v-for="(dia, index) in dias" :key="index" :value="dia.id">{{dia.day}}</option>
									</select>
								</div>
							</div>
							<!-- Create the editor container -->
							<p class="mb-0 mt-2">Descripción</p>
							<div class="editor" id="qDescripcion" ></div>
							<p class="mb-0 mt-2">Punto de partida</p>
							<div class="editor" id="qPartida"></div>
							<p class="mb-0 mt-2">Itinerario</p>
							<div class="editor" id="qItinerario"></div>
							<p class="mb-0 mt-2">Incluye</p>
							<div class="editor" id="qSiIncluye"></div>
							<p class="mb-0 mt-2">No incluye</p>
							<div class="editor" id="qNoIncluye"></div>
		
							<p class="mb-0 mt-2">Notas</p>
							<div class="editor" id="qNotas"></div>
							<div class="editor" id="qNotas"></div>
							<p class="mb-0 mt-2">Opciones</p>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" value="" id="chkAlimentacion" v-model="tour.alimentacion">
								<label class="form-check-label" for="chkAlimentacion"> Alimentación</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" value="" id="flexGuia"  v-model="tour.guia">
								<label class="form-check-label" for="flexGuia"> Guía </label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" value="" id="flexTickets"  v-model="tour.tickets">
								<label class="form-check-label" for="flexTickets"> Tickets </label>
							</div>
						</div>
						<div class="modal-footer">
							<button v-if="!activarEditar" type="button" @click="guardarTour()" class="btn btn-outline-primary"><i class="icofont-save"></i> Guardar anuncio</button>
							<button v-else type="button" @click="actualizarTour(tour)" class="btn btn-outline-primary"><i class="icofont-save"></i> Actualizar anuncio</button>
						</div>
					</div>
				</div>
			</div>
			<div class="position-relative">
				<div class="toast-container position-absolute bottom-0 end-0 p-3 me-4">
					<div class="toast align-items-center text-white bg-success border-0" id="tostadaOk" role="alert" aria-live="assertive" aria-atomic="true">
						<div class="d-flex">
							<div class="toast-body"> <i class="icofont-check"></i>
								{{mensajeBien}}
							</div>
							<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
						</div>
					</div>
					<div class="toast align-items-center text-white bg-danger border-0" id="tostadaMal" role="alert" aria-live="assertive" aria-atomic="true">
						<div class="d-flex">
							<div class="toast-body"> <i class="icofont-close-circled"></i>
								{{mensajeMal}}
							</div>
							<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
						</div>
					</div>
				</div>
			</div>
			<div class="offcanvas offcanvas-end" tabindex="-1" id="offPanel" aria-labelledby="offcanvasExampleLabel">
				<div class="offcanvas-header">
					<h5 class="offcanvas-title text-capitalize" id="offcanvasExampleLabel">{{tourActivo.nombre}}</h5>
					<button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
				</div>
				<div class="offcanvas-body">
					<div class="contenido"  v-if="indexGlobal!=-1">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch" id="chkVisible" @click="hacerVisible($event)" :checked="esVisible(indexGlobal)=='1'">
							<label v-if="esVisible(indexGlobal)=='1'" class="form-check-label text-primary" for="chkVisible"><i class="icofont-eye-alt"></i> Es visible</label>
							<label v-else class="form-check-label " for="chkVisible"><i class="icofont-eye-blocked"></i> No está publicado</label>
						</div>
						<div class="row col d-grid gap-2 col-6 mx-auto">
							<button type="button" class="btn btn-outline-dark" @click="abrirEdicion()"><i class="icofont-pen-alt-4"></i> Actualizar datos</button>
						</div>
						<div id="ocultar" class="d-none">
							<p class="my-1"><strong>Precio Peruanos</strong></p>
							<p class="my-1"><strong>Precio normal:</strong> <span>S/ {{formatoMoneda(tourActivo.oferta)}}</span> </p>
							<p class="my-1"><strong>Adultos:</strong> <span>S/ {{formatoMoneda(tourActivo.peruanos.adultos)}}</span> </p>
							<p class="my-1"><strong> Niños:</strong> <span>S/ {{formatoMoneda(tourActivo.peruanos.kids)}}</span> </p>
							<p class="my-1 mt-3"><strong>Precio Extranjeros</strong></p>
							<p class="my-1"><strong>Adultos:</strong> <span>S/ {{formatoMoneda(tourActivo.extranjeros.adultos)}}</span> </p>
							<p class="my-1"><strong> Niños:</strong> <span>S/ {{formatoMoneda(tourActivo.extranjeros.kids)}}</span> </p>
							<p class="my-1 mt-3"><strong>Duración:</strong> <span>{{queDuraDia(tourActivo.duracion.dias)}} / {{queDuraNoche(tourActivo.duracion.noches)}}</span></p>
							<p class="my-1 mt-3"><strong>1° Hora de inicio:</strong> <span>{{horaLatam(tourActivo.hora)}}</span></p>
							<p class="my-1 mt-3"><strong>Reglas de compra:</strong> </p>
							<p class="my-1 mt-3"><strong>Tiempo de anticipación:</strong> <span>{{queAnticipa(tourActivo.anticipacion)}}</span></p>
							<p class="my-1 mt-3"><strong>Cantidad min. de viajeros:</strong> <span>{{tourActivo.minimo}}</span></p>
							<p class="my-1 mt-3"><strong>Destino:</strong> <span class="text-capitalize">{{tourActivo.destino}} - {{queDepa(tourActivo.departamento)}}</span></p>
							<p class="my-1 mt-3"><strong>Actividades:</strong> <span>{{tourActivo.actividad}} {{variasActividades()}}</span></p>
							<p class="my-1 mt-3"><strong>Categorías:</strong> <span>{{variasCategorias()}}</span></p>
							<p class="my-1 mt-3"><strong>Descripción:</strong> <br> </p>
							<div class="w-100 text-break" v-html="tourActivo.descripcion"></div>
							<p class="my-1"><strong>Punto de partida:</strong> <br> </p>
							<div class="w-100 text-break" v-html="tourActivo.partida"></div>
							<p class="my-1"><strong>Itinerario:</strong> <br> </p>
							<div class="w-100 text-break" v-html="tourActivo.itinerario"></div>
							<p class="my-1"><strong>Incluye:</strong></p>
							<p class="ms-2" v-for="cadena in tourActivo.incluye.split('\n')"><i class="icofont-check-alt"></i> {{cadena}}</p>
							<p class="my-1 mt-3"><strong>No incluye:</strong></p>
							<p class="ms-2" v-for="cadena in tourActivo.noIncluye.split('\n')"><i class="icofont-close-line"></i> {{cadena}}</p>
							<p class="my-1"><strong>Notas:</strong> <br> </p>
							<div class="w-100 text-break" v-html="tourActivo.notas"></div>
		
							<div>
								<p></p>
							</div>
							<button type="button" @click="eliminar()" class="btn btn-danger mt-3"><i class="icofont-ui-delete"></i> Eliminar paquete</button>
						</div>
						<div class="row my-2">
							<div class="col" v-if="tourActivo.fotos.length<16">
								<p class="mb-0">Subir imágen:</p>
								<div class="input-group mb-3">
									<input type="file" class="form-control" ref="archivoFile" id="txtArchivo" accept="image/*" multiple>
									<button class="btn btn-outline-secondary" type="button" id="btnSubirArchivo" @click="subirANube()"><i class="icofont-upload-alt"></i></button>
								</div>
							</div>
							<div class="col" v-else>
								<p class="text-danger"><i class="icofont-gear-alt"></i> Se alcanzó el máximo de fotos</p>
							</div>
						</div>
						<p class="my-1 mt-3"><strong>Fotografías</strong></p>
						<div class="row row-cols-2" id="divFotografias">
							<div class="col" v-for="(imagen, indice) in tourActivo.fotos">
								<div class="card mb-3" >
									<img :src="'images/subidas/'+imagen.nombreRuta" class="card-img-top" alt="...">
									<ul class="list-group list-group-flush">
										<li class="list-group-item">
										<div class="form-check">
											<input class="form-check-input" type="radio" name="flexRadios" :id="'flexRadioDefault'+indice" @change="fotoPrincipal(indice);">
											<label class="form-check-label" :for="'flexRadioDefault'+indice"  @change="fotoPrincipal(indice);">
												<span class="text-primary" v-if="queIndice==indice">Img. Principal</span>
												<span v-else>Img. Secundaria</span>
											</label>
										</div>
										</li>
									</ul>
									<div class="card-body py-1 ps-3">
										<a href="#!" class="card-link text-danger text-decoration-none" @click="borrarFoto(indice)"><i class="icofont-close"></i> Borrar</a>
									</div>
								</div>
							</div>
						</div>
						<!-- <div class="my-1" v-for="imagen in tourActivo.fotos">
							<img :src="'images/subidas/'+imagen.nombreRuta" class="img-fluid img-thumbnail border-0" alt="">
						</div> -->
					</div>
				</div>
			</div>
			<div class="offcanvas offcanvas-start" tabindex="-1" id="offDescuentos" aria-labelledby="offDescuentosLabel">
				<div class="offcanvas-header">
					<h5 class="offcanvas-title" id="offDescuentosLabel">Descuentos</h5>
					<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
				</div>
				<div class="offcanvas-body">
					<p class="text-muted"><small>Paquete seleccionado:</small></p>
					<h5><svg class="icoMaleta" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" style="height:20px;width:auto;fill:currentColor;vertical-align:-0.18em;" aria-hidden="true" focusable="false"><path d="M320,153.6H192c-7.074,0-12.8,5.726-12.8,12.8c0,7.074,5.726,12.8,12.8,12.8h128c7.074,0,12.8-5.726,12.8-12.8 C332.8,159.326,327.074,153.6,320,153.6z"/><path d="M358.4,102.4H320V25.6h12.8c7.074,0,12.8-5.726,12.8-12.8c0-7.074-5.726-12.8-12.8-12.8H179.2 c-7.074,0-12.8,5.726-12.8,12.8c0,7.074,5.726,12.8,12.8,12.8H192v76.8h-38.4c-28.279,0-51.2,22.921-51.2,51.2v281.6 c0,28.279,22.921,51.2,51.2,51.2v12.8c0,7.074,5.726,12.8,12.8,12.8c7.074,0,12.8-5.726,12.8-12.8v-12.8h153.6v12.8 c0,7.074,5.726,12.8,12.8,12.8c7.074,0,12.8-5.726,12.8-12.8v-12.8c28.279,0,51.2-22.921,51.2-51.2V153.6 C409.6,125.321,386.68,102.4,358.4,102.4z M217.6,25.6h76.8v76.8h-76.8V25.6z M307.2,460.8H204.8V384 c0-14.114,11.486-25.6,25.6-25.6h51.2c14.114,0,25.6,11.486,25.6,25.6V460.8z M384,435.2c0,14.114-11.486,25.6-25.6,25.6h-25.6 V384c0-28.279-22.921-51.2-51.2-51.2h-51.2c-28.279,0-51.2,22.921-51.2,51.2v76.8h-25.6c-14.114,0-25.6-11.486-25.6-25.6V153.6 c0-14.114,11.486-25.6,25.6-25.6h204.8c14.114,0,25.6,11.486,25.6,25.6V435.2z"/></svg> {{tourActivo.nombre}}</h5>
					<div class="alert alert-success py-2 mt-2" v-if="descuentoAplicado">
						<p class="mb-0"><i class="icofont-sale-discount"></i> Descuento aplicado a nivel <strong class="text-capitalize">{{descuentoAplicado.alcance || 'individual'}}</strong></p>
						<p class="mb-0"><small>{{descuentoAplicado.nombre_descuento}} — <strong>{{descuentoAplicado.tipo_descuento=='monto' ? 'S/ ' : ''}}{{descuentoAplicado.valor_descuento}}{{descuentoAplicado.tipo_descuento=='porcentaje' ? ' %' : ''}}</strong>
							<span v-if="descuentoAplicado.dias">({{textoDiasPromocion(descuentoAplicado.dias)}})</span>
							<span v-else>({{fechaLatam(descuentoAplicado.fecha_inicio)}} - {{fechaLatam(descuentoAplicado.fecha_fin)}})</span>
						</small></p>
					</div>
					<p v-else class="text-muted mt-2 mb-0"><small>Sin descuento aplicado</small></p>
					<div class="w-100 my-4">
						<button class="btn btn-outline-secondary w-100" id="btnNuevoDescuento"> Nuevo descuento</button>
						<button class="btn btn-outline-primary w-100 mt-2" id="btnAgregarDiaDescuento" @click="abrirModalDiaDescuento()"><i class="icofont-calendar"></i> Agregar Día de descuento</button>
					</div>

					<div class="mb-4" v-if="promocionesDia.length">
						<div class="list-group">
							<div class="list-group-item" v-for="(promo, index) in promocionesDia" :key="promo.id || index">
								<div class="d-flex w-100 justify-content-between align-items-start">
									<p class="mb-1"><i class="icofont-calendar"></i> Descuento por días: <strong>{{ textoDiasPromocion(promo.dias) }}</strong></p>
									<button type="button" class="btn btn-danger btn-sm" @click="eliminarDescuento(promo.id)"><i class="icofont-ui-delete"></i></button>
								</div>
								<p class="mb-0"><small>{{ descripcionPromocionDia(promo) }}</small></p>
							</div>
						</div>
					</div>

					<p class="mb-2">Listado de descuentos individuales </p>
					<div class="list-group">
						<div href="#" class="list-group-item list-group-item-action " aria-current="true" v-for="(descuento, index) in descuentosIndividuales">
							<div class="d-flex w-100 justify-content-between">
								<p class="mb-1 text-capitalize">{{index+1}}. {{descuento.nombre_descuento}}</p>
								<button class="btn btn-danger btn-sm" @click.stop="eliminarDescuento(descuento.id)"><i class="icofont-ui-delete"></i></button>
							</div>
							<p v-if="esDescuentoUmbral(descuento.tipo_descuento)">S/ <strong>{{parsearUmbral(descuento.valor_descuento)[0]}}</strong> se descuenta: <strong>{{descuento.tipo_descuento=='umbral_porcentaje' ? parsearUmbral(descuento.valor_descuento)[1]+'%' : 'S/ '+parsearUmbral(descuento.valor_descuento)[1]}}</strong></p>
							<p v-else>Por <strong>{{descuento.tipo_descuento=='monto' ? 'S/' : ''}} {{descuento.valor_descuento}}{{descuento.tipo_descuento=='porcentaje' ? '%' : ''}}</strong> </p>
							
							<small>Desde {{fechaLatam(descuento.fecha_inicio)}}</small>
							<small>- Hasta {{fechaLatam(descuento.fecha_fin)}}</small>
							<span v-if="estadoDescuento(descuento.fecha_inicio, descuento.fecha_fin) === 'activo'" class="badge bg-success ms-2">Activo</span>
							<span v-else-if="estadoDescuento(descuento.fecha_inicio, descuento.fecha_fin) === 'por_aplicar'" class="badge bg-warning text-dark ms-2">Por aplicar</span>
							<span v-else class="badge bg-secondary ms-2">Vencido</span>
						</div>
					</div>
					<p v-if="descuentosIndividuales?.length==0"><i class="icofont-brush"></i> No hay descuentos</p>
				</div>
			</div>
			<div class="modal fade" id="modalNuevoDescuento" data-bs-backdrop="static" tabindex="-1">
				<div class="modal-dialog">
					<div class="modal-content">
						<div class="modal-header">
						<h5 class="modal-title">Nuevo descuento</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
							<div v-if="erroresDescuento" class="alert alert-danger alert-dismissible fade show" role="alert">
								<i class="icofont-close-circled"></i> {{erroresDescuento}}
								<button type="button" class="btn-close" @click="erroresDescuento = ''"></button>
							</div>
							<div class="mb-3">
								<label class="form-label" for="sltDescuentoPadre">Seleccione descuento disponible:</label>
								<p class="fst-italic"><small>Solo se mostrarán descuentos de alcance 'paquetes' o 'individual'</small></p>
								<select class="form-select" id="sltDescuentoPadre" v-model="nuevoDescuento.id" @change="asignarDescuento(nuevoDescuento.id)">
									<option v-for="descuento in listaDescuentos" :value="descuento.id">{{descuento.promocion}} — {{descuento.alcance || 'individual'}}</option>
									<option v-if="listaDescuentos.length==0" value="-1">No hay descuentos registrados</option>
								</select>
							</div>
							<hr>
							<div class="mb-3">
								<p class="mb-1 fw-bold"><i class="icofont-info-circle"></i> Información del descuento</p>
								<p class="mb-0"><small class="text-muted">Tipo de descuento:</small> <strong class="text-capitalize">{{nuevoDescuento.tipo_descuento}}</strong></p>
								<p class="mb-0"><small class="text-muted">Valor de descuento:</small> <strong>{{nuevoDescuento.tipo_descuento=='monto' ? 'S/ ' : ''}}{{nuevoDescuento.valor_descuento}}{{nuevoDescuento.tipo_descuento=='porcentaje' ? ' %' : ''}}</strong></p>
								<p class="mb-0"><small class="text-muted">Fecha de inicio:</small> <strong>{{nuevoDescuento.fecha_inicio ? fechaLatam(nuevoDescuento.fecha_inicio) : '—'}}</strong></p>
								<p class="mb-0"><small class="text-muted">Fecha de fin:</small> <strong>{{nuevoDescuento.fecha_fin ? fechaLatam(nuevoDescuento.fecha_fin) : '—'}}</strong></p>
							</div>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-outline-primary" @click="crearDescuento"><i class="icofont-save"></i> Crear descuento</button>
						</div>
					</div>
				</div>
			</div>

			<div class="modal fade" id="modalDiaDescuento" data-bs-backdrop="static" tabindex="-1">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title">Día de descuento</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<div v-if="erroresPromocionDia" class="alert alert-danger alert-dismissible fade show" role="alert">
							<i class="icofont-close-circled"></i> {{erroresPromocionDia}}
							<button type="button" class="btn-close" @click="erroresPromocionDia = ''"></button>
						</div>
						<div class="mb-3">
							<label class="form-label"><i class="icofont-calendar me-1"></i>Días</label>
							<div class="d-flex flex-wrap gap-3">
								<div class="form-check" v-for="dia in diasSemana" :key="dia">
									<input class="form-check-input" type="checkbox" :id="'chkDiaPromo_' + dia" :value="dia" v-model="nuevaPromocionDia.dias">
									<label class="form-check-label" :for="'chkDiaPromo_' + dia">{{dia}}</label>
								</div>
							</div>
						</div>
						<div class="mb-3">
							<label for="tipoDiaDescuento" class="form-label"><i class="bi bi-list-check me-1"></i>Tipo de Descuento</label>
							<select class="form-select" id="tipoDiaDescuento" v-model="nuevaPromocionDia.tipo">
								<option value="" disabled>Selecciona el tipo...</option>
								<option value="combo">Promoción</option>
								<option value="porcentaje">Porcentaje (%)</option>
								<option value="monto">Monto Fijo (S/)</option>
								<option value="umbral_monto">Umbral de compra - Monto fijo (S/)</option>
								<option value="umbral_porcentaje">Umbral de compra - Porcentaje (%)</option>
							</select>
						</div>
						<div class="mb-3" v-if="!esUmbralPromocionDia">
							<label for="valorDiaDescuento" class="form-label"><i class="bi bi-cash-coin me-1"></i>Valor del Descuento</label>
							<div class="input-group">
								<input :type="nuevaPromocionDia.tipo == 'combo' ? 'text' : 'number'" class="form-control" id="valorDiaDescuento"
									:placeholder="nuevaPromocionDia.tipo == 'combo' ? '2x1' : '0.00'"
									:min="nuevaPromocionDia.tipo == 'combo' ? undefined : 0"
									:step="nuevaPromocionDia.tipo == 'combo' ? undefined : '0.01'"
									v-model="nuevaPromocionDia.valor">
								<span class="input-group-text" v-if="nuevaPromocionDia.tipo != 'combo'">{{simboloPromocionDia}}</span>
							</div>
						</div>
						<div class="mb-3" v-if="esUmbralPromocionDia">
							<label for="umbralMinimoDia" class="form-label"><i class="bi bi-cart-check me-1"></i>Monto mínimo de compra</label>
							<div class="input-group mb-3">
								<span class="input-group-text">S/</span>
								<input type="number" class="form-control" id="umbralMinimoDia" placeholder="1000" min="0" step="0.01" v-model="nuevaPromocionDia.umbralMinimo">
							</div>
							<label for="umbralDescuentoDia" class="form-label"><i class="bi bi-tags me-1"></i>Descuento aplicado</label>
							<div class="input-group">
								<input type="number" class="form-control" id="umbralDescuentoDia" placeholder="100" min="0" step="0.01" v-model="nuevaPromocionDia.umbralDescuento">
								<span class="input-group-text">{{simboloUmbralPromocionDia}}</span>
							</div>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
						<button type="button" class="btn btn-outline-primary" @click="agregarPromocionDia()"><i class="icofont-save"></i> Agregar</button>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Producción -->
<!-- <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script> -->
<!-- Desarrollo -->
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
	
	
	<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.10.2/dist/umd/popper.min.js" integrity="sha384-7+zCNj/IqJ95wo16oMtfsKbZ9ccEh31eOz1HGyDuCQ6wgnyJNSYdrPa03rtR1zdB" crossorigin="anonymous"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js" integrity="sha384-QJHtvGhmr9XOIpI6YVutG+2QOK9T+ZnN4kzFN1RtK3zEFEIsxhlmWl5/YESvpZ13" crossorigin="anonymous"></script>
	<script src="js/quill.min.js"></script>
	<script src="js/axios.min.js"></script>
	<script src="js/moment.min.js"></script>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
	<script src="./configuracion.js?v=1.0"></script>
	<script>
	var modalNuevo, modalNuevoPack, qDescripcion, qPartida, qItinerario, qNotas, offPanel,
	qSiIncluye, qNoIncluye,
	tostadaOk, tostadaMal;
	//var rutaDocs = 'C:/xampp8/htdocs/euroAndinoApi/subidas/'; 
	var rutaDocs = '/home/fhuczgkg/public_html/app/render/images/sinmarca/'
	var app = Vue.createApp({
		data() { return {
			//servidor: 'http://localhost/appTours/api/',
			servidor: window.lugarApi, fechasAnuladas:[], fechaSeleccionada:moment().format('YYYY-MM-DD'),
			tour:{
				nombre: '', url:'',
				peruanos:{ adultos: 0, kids: 0 },
				extranjeros:{ adultos:0, kids:0 },
				cupos: 1, duracion: {dias:1, noches:1}, hora: "12:00",
				anticipacion: 1, minimo: 1, transporte:3, alojamiento: 1,
				destino: '', departamento: '', actividad:'', categoria:'',
				descripcion: '', partida: '', itinerario: '', incluye: '', noIncluye:'', notas:'', fotos:[], tipo:2, oferta:0, actividades:[], categorias: [], atencion:[]
			},
			transportes: [
				{ id: 0, transporte: "ninguno", idTransporte: 3 },
				// Terrestre (1)
				{ id: 1, transporte: "tren", idTransporte: 1 },
				{ id: 2, transporte: "bus", idTransporte: 1 },
				// Aéreo (2)
				{ id: 3, transporte: "avión", idTransporte: 2 },
				{ id: 4, transporte: "avioneta", idTransporte: 2 },
				// Acuático (4)
				{ id: 5, transporte: "barco", idTransporte: 4 },
				{ id: 6, transporte: "lancha", idTransporte: 4 }
			],
			mensajeBien:'Guardado correctamente', mensajeMal:'Hubo un error al conectar',
			variosTours:[], todosTours:[], idGlobal:-1, indexGlobal:-1, tourActivo:[],
			duracion: [{clave: 1, valor: 'Half Day (Medio día)'}, {clave: 2, valor: 'Full Day (1 día)'} ], duracionNoches:[{clave: 1, valor:'0 noches'}, {clave: 2, valor:'1 noche'}],
			anticipacion: [{clave: 1, valor: 'Horas'}, {clave: 2, valor: '1 día'} ], antes:0,
			departamentos:['Amazonas', 'Ancash', 'Apurimac', 'Arequipa', 'Ayacucho', 'Cajamarca', 'Cusco', 'Callao', 'Huancavelica','Huánuco', 'Ica', 'Junín', 'La Libertad', 'Lambayeque', 'Lima', 'Loreto', 'Madre de Dios', 'Moquegua', 'Pasco', 'Piura', 'Puno','San Martín', 'Tacna', 'Tumbes', 'Ucayali' ],
			activarEditar:false, categorias2:[], actividades2:[], queIndice:-1, idDepartamento:-1, alojamientos:[],
			dias: [{'id':0,'day':'Domingo'},{'id':1,'day':'Lunes'},{'id':2,'day':'Martes'},{'id':3,'day':'Miércoles'},{'id':4,'day':'Jueves'},{'id':5,'day':'Viernes'},{'id':6,'day':'Sábado'}],
			diasSemana: ['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'],
			nuevaPromocionDia: { dias: [], tipo: '', valor: '', umbralMinimo: '', umbralDescuento: '' },
			erroresPromocionDia: '',
			descuentos:[], nuevoDescuento:{ id_tour: -1, promocion_id:-1, id:-1, nombre_descuento:'', tipo_descuento:'monto', valor_descuento:0, fecha_inicio:'', fecha_fin:'' }, erroresDescuento: '', listaDescuentos:[], listadoCiudades:[], ciudadSeleccionada:null, descuentoAplicado: null
			}
		},
		mounted:function(){
			this.verTours();
			this.cargarComplementos();
			modalNuevo = new bootstrap.Modal( document.getElementById('modalNuevo') );
			
			tostadaOk = new bootstrap.Toast( document.getElementById('tostadaOk') );
			tostadaMal = new bootstrap.Toast( document.getElementById('tostadaMal') );
			offPanel = new bootstrap.Offcanvas( document.getElementById('offPanel') );
			
			document.getElementById('btnNuevoDescuento').addEventListener('click', () => {
				bootstrap.Modal.getOrCreateInstance(document.getElementById('modalNuevoDescuento')).show();
			});
			
			const Block = Quill.import('blots/block');
			Block.tagName = 'div';  // Cambia P por DIV
			Quill.register(Block, true);
			
			for (let dia = 2; dia <= 31; dia++) {
				this.duracion.push({ clave: dia+1, valor: dia + ' días' });
				this.duracionNoches.push({ clave: dia+1, valor: dia + ' noches' });
			}
				for (let dia = 2; dia <= 15; dia++) {
				this.anticipacion.push({ clave: dia+1, valor: dia + ' días' });
			}
			this.anticipacion.push({ clave: 31, valor: 31 + ' días' });
			for (let mes = 2; mes <= 11; mes++) {
				this.anticipacion.push({ clave: mes*31, valor: mes + ' meses' });
			}
			this.anticipacion.push({ clave: 365, valor: '1 año' });

			var toolbarOptions = [
			  ['bold', 'italic', 'underline', 'strike'],
			  [{ 'list': 'ordered'}, { 'list': 'bullet' }],
				[{ 'header': [3, 4, false] }],
				[{ 'align': [] }],
			];

			qDescripcion = new Quill('#qDescripcion', { theme: 'snow', modules: {
		    toolbar: toolbarOptions
		  } });
			qPartida = new Quill('#qPartida', { theme: 'snow', modules: {
		    toolbar: toolbarOptions
		  } });
			qItinerario = new Quill('#qItinerario', { theme: 'snow', modules: {
		    toolbar: toolbarOptions
		  } });
			qNotas = new Quill('#qNotas', { theme: 'snow', modules: {
		    toolbar: toolbarOptions
		  } });
			qSiIncluye = new Quill('#qSiIncluye', { theme: 'snow', modules: { toolbar: toolbarOptions} });
			qNoIncluye = new Quill('#qNoIncluye', { theme: 'snow', modules: { toolbar: toolbarOptions} });
	
			
			
		},
		methods:{
			async vetarFecha(){
				if(!this.tourActivo.fechas)
					this.tourActivo['fechas']=[]
				this.tourActivo.fechas.push({fecha: this.fechaSeleccionada})
				this.actualizarTour(this.tourActivo);
			},
			eliminarFecha(indice){
				this.tourActivo.fechas.splice(indice, 1)
				this.actualizarTour(this.tourActivo)
			},
			async cargarComplementos(){
				let servComplementos  = await fetch(this.servidor+'pedirComplementos.php',{
					method:'POST'
				})
				axios.post(this.servidor + 'Alojamientos.php',{
					pedir: 'listar'
				})
				.then(serv=> this.alojamientos = serv.data )
				/* .done()
				.done(letra =>{
					console.log( letra );
				}); */
				let resServidor = await servComplementos
				 resServidor.json().then((queVino)=>{
					this.actividades2  = queVino[0];
					this.categorias2  = queVino[1];
					
					//Obtener el valor de lo seleccionado
					//$('#sltActividad2').selectpicker('val');
					//asignar valor
					//$('#sltActividad2').selectpicker('val', ['51', '53']);
					
				}).then(()=>{
					$('#sltActividad2').selectpicker('refresh');
					$('#sltCategoria2').selectpicker('refresh');
				})
				axios.post(this.servidor + 'Descuentos.php', {
					pedir:'listarPromociones',
					visible: 1
				})
				.then(response=>{
					// Solo promociones de alcance 'paquetes' o 'individual' aplican a este panel
					this.listaDescuentos = response.data.filter( d => d.alcance == 'paquetes' || d.alcance == 'individual' )
				})
			},
			nuevoTourSimple(){
				this.tour={
					nombre: '', url:'',
					peruanos:{ adultos: 0, kids: 0 },
					extranjeros:{ adultos:0, kids:0 },
					cupos: 1, duracion: {dias:1, noches:1}, hora: "12:00",
					anticipacion: 1, minimo: 1, transporte:3, alojamiento: 1,
					destino: '', departamento: '', actividad:'', categoria:'',
					descripcion: '', partida: '', itinerario: '', incluye: '', noIncluye:'', notas:'', fotos:[], tipo:2, oferta:0, actividades:[], categorias: [], atencion:[]
				}
				this.activarEditar=false;
				$('#sltActividad2').selectpicker('val', '');
				$('#sltCategoria2').selectpicker('val', '');
				$('#sltDias').selectpicker('val', '');
				modalNuevo.show();
			},
			extraerHtml(){
				this.tour.descripcion = qDescripcion.root.innerHTML.trim();
				this.tour.partida = qPartida.root.innerHTML.trim();
				this.tour.itinerario = qItinerario.root.innerHTML.trim();
				this.tour.incluye = qSiIncluye.root.innerHTML.trim();
				this.tour.noIncluye = qNoIncluye.root.innerHTML.trim();
				this.tour.notas = qNotas.root.innerHTML.trim();
				if($('#sltActividad2').selectpicker('val') !=null){
					this.tour.actividades = $('#sltActividad2').selectpicker('val');
				}else{
					this.tour.actividades = [];
				}
				if($('#sltCategoria2').selectpicker('val') !=null){
					this.tour.categorias = $('#sltCategoria2').selectpicker('val');
				}else{
					this.tour.categorias = [];
				}
				if($('#sltDias').selectpicker('val') !=null){
					this.tour.atencion = $('#sltDias').selectpicker('val');
				}else{
					this.tour.atencion = [];
				}
			},
			guardarTour(){
				this.extraerHtml();
				console.log( this.tour );

				axios.post(this.servidor+'guardarPaquete.php', { tour: this.tour, actividad: this.tour.actividad, categoria: this.tour.categoria })
				.then((response)=>{ //console.log( response.data );
					if(response.data =='ok'){
						this.verTours();
						modalNuevo.hide();
						tostadaOk.show();

					}
				})
				.catch((error)=>{ console.log( error );});
				
				
			},
			async verTours(){
				var that = this;
				this.todosTours=[];
				this.variosTours=[];
			
				let respuesta = await axios.get(this.servidor+'verPaquetes.php');
				respuesta.data.forEach(dato=>{
					that.todosTours.push(dato)
					that.variosTours.push(JSON.parse(dato.contenido));
				})
				//console.log( that.variosTours );
			},
			obtenerHTML(){
				//Getting el contenido en HTML para la DB
				//Para coger de uno solo llamar al ID
				console.log( qDescripcion.root.innerHTML.trim() );
			},
			setearHTML(){
				//Seteando un HTML al editor				
				qDescripcion.setContents([])
		    qDescripcion.clipboard.dangerouslyPasteHTML(0, '<p>Hola <em><u> mundo!</u></em></p><p>Texto simple</p>');
			},
			esVisible(index){
				return this.todosTours[index].visible;
			},
			queId(index){
				return this.todosTours[index].id;
			},
			cargarPanel(queEs, indexEs){
				$('#sltActividad2').selectpicker('val', '');
				$('#sltCategoria2').selectpicker('val', '');
				$('#sltDias').selectpicker('val', '');
				this.idGlobal = queEs;
				this.indexGlobal = indexEs;
				this.tourActivo = this.variosTours[indexEs];
				this.queIndice=0;
				offPanel.show();
				
				
			},
			subirANube(){
				var that = this; let nombreSubida='';
				//this.archivo = this.$refs.archivoFile.files[0];
				for(const archivoMulti of this.$refs.archivoFile.files ){
					this.archivo = archivoMulti ;

					//console.log( archivoMulti.size );
					if( archivoMulti.size<=1000000){
						let formData = new FormData();
						formData.append('archivo', archivoMulti );
						formData.append('ruta', rutaDocs);
						
						axios.post(this.servidor+'subidaAdjunto.php', formData, {
							headers: {
								'Content-Type' : 'multipart/form-data'
							}
						}).then( function (response){
							console.log( response.data );
							if( response.data =='Error subida' ){
								nombreSubida='';
								console.log( 'err1' );
							}else{ //subió bien
								console.log( 'subio bien al indice ' + that.indexGlobal  );
								if(that.tourActivo.fotos == '') that.tourActivo.fotos = []
								that.tourActivo.fotos.push({
									'nombreRuta': response.data
								});
								
								that.actualizarTour(that.tourActivo);
								// if(that.tourActivo==1){}
							} 
	
						}).catch(function(ero){
							console.log( 'err2' + ero );
							//that.$emit('mostrarToastMal', 'Error subiendo el archivo adjunto'); return false;
						})
					}else{
						alert('La imágen es muy pesada, debe subir una menor a 1 MB')
					}
				}
			},
			actualizarTour(queTour){
				this.extraerHtml();
				// La url es de solo lectura y se genera desde el nombre;
				// el servidor la vuelve a generar al guardar
				{
					if(queTour==null){ queTour = this.tourActivo }
					queTour.url =this.tourActivo.url 
					queTour.queUrl =this.tourActivo.url 
					
					axios.post(this.servidor+'actualizarTours.php', { id: this.idGlobal, tour: queTour, actividad: this.tour.actividad, categoria: this.tour.categoria, url: this.tourActivo.url })
					.then((response)=>{ console.log( response.data );
						if( response.data.tour ){
							let index = this.todosTours.findIndex(t => t.id == this.idGlobal);
							if(index !== -1){
								this.todosTours[index] = response.data.tour;
								this.variosTours[index] = JSON.parse(response.data.tour.contenido);
							}
							this.mensajeBien = "Se actualizó correctamente";
							modalNuevo.hide();
							tostadaOk.show();
						}
					})
					.catch((error)=>{ console.log( error );});
				}
			},
			eliminar(){
				if(confirm('¿Realmente desea eliminar el paquete?')){
					axios.post(this.servidor+'eliminarTour.php', { id: this.idGlobal })
						.then((response)=>{ console.log( response.data );
							if(response.data =='ok'){
								this.mensajeBien = "Se actualizó correctamente";
								offPanel.hide();
								tostadaOk.show();
								this.verTours();
							}
						})
						.catch((error)=>{ console.log( error );});
				}
			},
			variasActividades(){
				if(this.tourActivo.actividades.length>0){
					var actividades = "";
					this.tourActivo.actividades.forEach(actividad =>{
						actividades += " "+this.actividades2.find(x=> x.id === actividad )?.concepto+",";
					});
					return actividades.substring(0, actividades.length-1)
				}
			},
			variasCategorias(){
				if(this.tourActivo.categorias.length>0){
					var categorias = "";
					this.tourActivo.categorias.forEach(actividad =>{
						categorias += " "+this.categorias2.find(x=> x.id === actividad )?.concepto+",";
					});
					return categorias.substring(0, categorias.length-1)
				}
			},
			formatoMoneda(valor){
				return parseFloat(valor).toFixed(2)
			},
			queDuraDia(duracion){
				//return this.duracion[duracion].valor;
				return this.duracion.find( x => x.clave === duracion )?.valor;
			},
			queDuraNoche(duracion){ 
				//return this.duracionNoches[duracion].valor; 
				return this.duracionNoches.find( x => x.clave === duracion )?.valor
			},
			estadoDescuento(fechaInicio, fechaFin){
				const hoy = moment().startOf('day');
				const inicio = moment(fechaInicio, 'YYYY-MM-DD').startOf('day');
				const fin = moment(fechaFin, 'YYYY-MM-DD').endOf('day');
				if(!inicio.isValid() || !fin.isValid()) return 'vencido';
				if(hoy.isBefore(inicio)) return 'por_aplicar';
				if(hoy.isAfter(fin)) return 'vencido';
				return 'activo';
			},
			esDescuentoUmbral(tipo){
				tipo = (tipo || '').toString().trim().toLowerCase();
				return tipo === 'umbral_monto' || tipo === 'umbral_porcentaje';
			},
			parsearUmbral(valor){
				try {
					let partes = JSON.parse(valor);
					return Array.isArray(partes) ? partes : [];
				} catch (error) {
					return [];
				}
			},
			fechaLatam(fecha){
				return( moment(fecha, 'YYYY-MM-DD').format('DD/MM/YYYY') )
			},
			horaLatam(hora){
				return( moment(hora, 'HH:mm').format('h:mm a') )
			},
			queAnticipa(valor){
				if(valor >= 365)
						return '1 año'
				if(valor > 31)
					return parseInt(valor/31) + ' meses'
				else
					return this.anticipacion[parseInt(valor)-1]?.valor;
			},
			queDepa(valor){
				return this.departamentos[valor];
			},
			async hacerVisible(e){
				let response = await axios.post(this.servidor + 'hacerVisible.php', {id: this.idGlobal, visible: e.target.checked});
				
				let indexJuego = this.todosTours.map( tour => tour.id ).indexOf(this.idGlobal);
				//console.log( indexJuego );
				this.todosTours[indexJuego].visible=e.target.checked;
			},
			tipoTransporteChange(){
				if( this.tour.transporte == 3 ) this.tour.idTransporte = null
			},			seleccionarCiudad(ciudad){
				this.$refs.txtFiltroCiudad.value = ciudad
				this.ciudadSeleccionada = ciudad;
				this.buscarProducto()
			},
			abrirEdicion(){
				this.activarEditar=true;
				if (!this.tourActivo.antes) this.tourActivo.antes =0
				this.tour = {...this.tourActivo};
				$('#sltActividad2').selectpicker('val', this.tour.actividades);
				$('#sltCategoria2').selectpicker('val', this.tour.categorias);
				$('#sltDias').selectpicker('val', this.tour.atencion);
				qDescripcion.setContents([]); qDescripcion.clipboard.dangerouslyPasteHTML(0, this.tour.descripcion);
				qPartida.setContents([]); qPartida.clipboard.dangerouslyPasteHTML(0, this.tour.partida);
				qItinerario.setContents([]); qItinerario.clipboard.dangerouslyPasteHTML(0, this.tour.itinerario);
				qSiIncluye.setContents([]); qSiIncluye.clipboard.dangerouslyPasteHTML(0, this.tour.incluye);
				qNoIncluye.setContents([]); qNoIncluye.clipboard.dangerouslyPasteHTML(0, this.tour.noIncluye);
				qNotas.setContents([]); qNotas.clipboard.dangerouslyPasteHTML(0, this.tour.notas);

				offPanel.hide();
				modalNuevo.show();
			},
			seleccionarCiudad(ciudad){
				this.$refs.txtFiltroCiudad.value = ciudad
				this.ciudadSeleccionada = ciudad;
				this.buscarProducto('ciudad')
			},
			async buscarProducto(tipo=null){
				if(tipo !== 'ciudad'){
					this.listadoCiudades = []
					this.$refs.txtFiltroCiudad.value =''
				}
				var that = this;
				let respuesta = await axios.post(this.servidor+'buscarTour.php', {
					texto: this.$refs.txtFiltro.value.replace(/\//g, '\\/'),
					ciudad: this.$refs.txtFiltroCiudad.value,
					tipo: 2,
					departamento: this.idDepartamento
				})
				this.todosTours=[];
				this.variosTours=[];
				
				respuesta.data.forEach(dato=>{
					that.todosTours.push(dato)
					const datoFormateado = JSON.parse(dato.contenido)
					that.variosTours.push(datoFormateado);
					if(tipo && !this.listadoCiudades.includes(datoFormateado.destino))
						this.listadoCiudades.push(datoFormateado.destino)
				});
			},
			async fotoPrincipal(queIndice){
				let copia = [...this.tourActivo.fotos];
				//console.log( 'copia' ); console.log( [...copia] );
				let principal = copia[queIndice];
				//console.log('que agrego'); console.log([principal])
				copia.splice(queIndice, 1)
				copia.unshift(principal);
				//console.log( 'nuevo' ); console.log( [...copia] );
				this.tourActivo.fotos = [...copia];
				this.actualizarTour();
				document.getElementById(`flexRadioDefault${queIndice}`).checked=false;
				document.getElementById(`flexRadioDefault0`).checked=true;
				this.queIndice=0;
				/* let datos = new FormData();
				datos.append('id', this.idGlobal)
				datos.append('fotos', JSON.stringify(copia));
				let respServ = await fetch(this.servidor+ 'actualizarFotos.php',{
					method:'POST', body: datos
				});
				console.log( await respServ.text() ); */
			},
			async borrarFoto(queIndice){
				if(confirm('¿Desea borrar la foto?')){
					let datos = new FormData();
					let copia = [...this.tourActivo.fotos];
					let nomArchivo = this.tourActivo.fotos[queIndice].nombreRuta;
					let borrar = copia[queIndice];
					this.tourActivo.fotos.splice(queIndice, 1)
	
					datos.append('foto', nomArchivo);
					let respServ = await fetch(this.servidor+'borrarFoto.php', {
						method:'POST', body:datos
					})
					if( await respServ.text()=='ok'){
						this.actualizarTour()
					}
				}
			},
			async eliminarTour(index){
				if(confirm(`¿Desea eliminar el tour ${this.variosTours[index].nombre}?`)){
					const servidor =await axios.post(this.servidor + 'eliminarTour.php', {
						id: this.todosTours[index].id
					})
					.then( respuesta =>{
						if(respuesta.data =='ok')
							this.buscarProducto()
					})
				}
			},
			async clonar(index){
				if(confirm(`¿Desea clonar el servicio de: ${this.variosTours[index].nombre}?`)){
					const servidor = await axios.post(this.servidor + 'clonarTour.php',{
						id: this.todosTours[index].id,//, fotos: this.todosTours[index].fotos
						url: this.todosTours[index].url
					})
					.then( respuesta =>{
						if(respuesta.data =='ok')
							this.verTours()
					})
				}
			},
			abrirLink(index){
				window.open(`https://grupoeuroandino.com/tours/${this.variosTours[index].url}`, '_blank');
			},
			abrirDescuentos(index){
				window.open(`https://grupoeuroandino.com/tours/${this.variosTours[index].url}/descuentos`, '_blank');
			},
			verDescuentos(index){
				// Fija el paquete, pide a funcionesDescuento.php (via Descuentos.php -> descuentosTour)
				// el descuento aplicado con su id y recién abre el offcanvas
				this.tourActivo = this.variosTours[index];
				this.idGlobal = this.todosTours[index].id;
				this.cargarDescuentosTour();
				bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('offDescuentos')).show();
			},
			crearURL(){
				// Slug igual al que genera el servidor (api/slug.php):
				// "link de vacaciones"      -> "link-de-vacaciones"
				// 'link de "vaciones"?'     -> "link-de-vaciones"
				// "Tour (2 días) - ¡Cusco!" -> "tour-2-dias-cusco"
				const omitidos = ['?','(',')',"'",'"','¡','!','¿',',','.',':',';','/','\\','*','+','@','#','%','&','=','<','>','[',']','{','}','|','~','^','`','“','”','‘','’','´','¨','·','…'];
				let url = (this.tour.nombre || '').toLowerCase();
				omitidos.forEach( simbolo => { url = url.split(simbolo).join('') });

				url = url
					.replace(/[áàäâãå]/g, 'a')
					.replace(/[éèëê]/g, 'e')
					.replace(/[íìïî]/g, 'i')
					.replace(/[óòöôõ]/g, 'o')
					.replace(/[úùüû]/g, 'u')
					.replace(/ñ/g, 'n')
					.replace(/ç/g, 'c')
					.replace(/[^a-z0-9]+/g, '-')   // espacios y demás símbolos -> guion
					.replace(/^-+|-+$/g, '');     // sin guiones en los extremos

				this.tourActivo.url= url;
				this.tour.url = this.tourActivo.url;
				this.tour.queUrl = this.tourActivo.url;
				console.log('salir este', url);
			},
			asignarDescuento(idDescuento){
				let index = this.listaDescuentos.findIndex(d=>d.id==idDescuento)
				if(index!=-1){
					const descuento = this.listaDescuentos[index]
					this.nuevoDescuento.promocion_id = descuento.id
					this.nuevoDescuento.nombre_descuento = descuento.promocion
					this.nuevoDescuento.tipo_descuento = descuento.tipo
					this.nuevoDescuento.tipo_descuento = descuento.tipo
					this.nuevoDescuento.valor_descuento = descuento.valor
					this.nuevoDescuento.fecha_inicio = descuento.inicio
					this.nuevoDescuento.fecha_fin = descuento.fin
				}
			},
			agregarDescuento(){
				if(!this.tourActivo.descuentos) this.tourActivo.descuentos = [];
				if(this.nuevoDescuento.titulo && this.nuevoDescuento.descuento){
					this.tourActivo.descuentos.push({...this.nuevoDescuento});
					this.actualizarTour(this.tourActivo);
					this.nuevoDescuento = { titulo:'', descripcion:'', descuento:'' };
				}
			},
			eliminarDescuento(idDescuento){
				if(confirm('¿Desea eliminar el descuento?')){
					axios.post(this.servidor + 'Descuentos.php', {
						pedir:'borrar',
						id: idDescuento
					})
					.then( respuesta =>{
						if(respuesta.data =='ok'){
							this.cargarDescuentosTour();
						}
					})
					.catch( error =>{ console.log( error ) });
				}
			},
			crearDescuento(){
				this.erroresDescuento = '';
				
				if(!this.nuevoDescuento.nombre_descuento || this.nuevoDescuento.nombre_descuento.trim() === '') {
					this.erroresDescuento = 'El nombre del descuento es obligatorio';
					return;
				}
				
				if(!this.nuevoDescuento.fecha_inicio) {
					this.erroresDescuento = 'La fecha de inicio es obligatoria';
					return;
				}
				
				if(!this.nuevoDescuento.fecha_fin) {
					this.erroresDescuento = 'La fecha de fin es obligatoria';
					return;
				}
				
				if(parseFloat(this.nuevoDescuento.valor_descuento) <= 0) {
					this.erroresDescuento = 'El valor del descuento debe ser mayor a 0';
					return;
				}
				
				this.nuevoDescuento.id_tour = this.idGlobal;
				axios.post(this.servidor + 'Descuentos.php', {
					pedir:'crear',
					descuento: this.nuevoDescuento
				})
				.then( respuesta =>{
					if(respuesta.data && respuesta.data.status == 'ok'){
						this.cargarDescuentosTour();
						this.nuevoDescuento = { id_tour: this.idGlobal, nombre_descuento:'', tipo_descuento:'monto', valor_descuento:0, fecha_inicio:'', fecha_fin:'' };
						this.erroresDescuento = '';
						bootstrap.Modal.getInstance(document.getElementById('modalNuevoDescuento')).hide();
					}else{
						this.erroresDescuento = 'No se pudo asignar el descuento';
					}
				})
				.catch( error =>{
					console.log( error );
					this.erroresDescuento = 'No se pudo asignar el descuento';
				});
			},
			abrirModalDiaDescuento(){
				this.erroresPromocionDia = '';
				this.nuevaPromocionDia = { dias: [], tipo: '', valor: '', umbralMinimo: '', umbralDescuento: '' };
				bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDiaDescuento')).show();
			},
			async agregarPromocionDia(){
				this.erroresPromocionDia = '';
				let promo = this.nuevaPromocionDia;
				if(!promo.dias || promo.dias.length === 0){
					this.erroresPromocionDia = 'Selecciona al menos un día';
					return;
				}
				if(!promo.tipo){
					this.erroresPromocionDia = 'Selecciona un tipo de descuento';
					return;
				}
				let esUmbral = this.esUmbralPromocionDia;
				if(esUmbral){
					if(!promo.umbralMinimo || parseFloat(promo.umbralMinimo) <= 0){
						this.erroresPromocionDia = 'Ingresa el monto mínimo de compra';
						return;
					}
					if(!promo.umbralDescuento || parseFloat(promo.umbralDescuento) <= 0){
						this.erroresPromocionDia = 'Ingresa el valor del descuento';
						return;
					}
				} else if(promo.tipo === 'combo'){
					if(!/^\d+x\d+$/i.test(String(promo.valor || '').trim())){
						this.erroresPromocionDia = 'El valor del descuento combo debe tener el formato: (2x1, 3x2)';
						return;
					}
				} else if(!promo.valor || parseFloat(promo.valor) <= 0){
					this.erroresPromocionDia = 'Ingresa un valor de descuento mayor a 0';
					return;
				}

				let diasSeleccionados = this.diasSemana.filter(dia => promo.dias.includes(dia));
				let diasIso = diasSeleccionados.map(dia => this.diasSemana.indexOf(dia) + 1);
				let valorDescuento = esUmbral
					? JSON.stringify([parseFloat(promo.umbralMinimo), parseFloat(promo.umbralDescuento)])
					: String(promo.valor).trim();
				let descuento = {
					id_tour: this.idGlobal,
					promocion_id: null,
					nombre_descuento: 'Descuento por días: ' + this.textoDiasPromocion(diasIso),
					tipo_descuento: promo.tipo,
					valor_descuento: valorDescuento,
					fecha_inicio: null,
					fecha_fin: null,
					dias: JSON.stringify(diasIso)
				};
				try {
					let resp = await axios.post(this.servidor + 'Descuentos.php', {
						pedir: 'crear',
						descuento: descuento
					});
					if(resp.data && resp.data.status === 'ok'){
						bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDiaDescuento')).hide();
						this.cargarDescuentosTour();
					}else{
						this.erroresPromocionDia = 'No se pudo guardar el descuento por días';
					}
				} catch(error) {
					console.log(error);
					this.erroresPromocionDia = 'No se pudo guardar el descuento por días';
				}
			},
			esDescuentoPorDia(descuento){
				let dias = descuento?.dias;
				if(dias === null || dias === undefined) return false;
				let texto = String(dias).trim();
				return texto !== '' && texto !== 'null' && texto !== '[]';
			},
			textoDiasPromocion(dias){
				let lista = dias;
				if(typeof lista === 'string'){
					try { lista = JSON.parse(lista); } catch (error) { lista = String(lista).split(','); }
				}
				if(!Array.isArray(lista)) lista = [lista];
				let etiquetas = lista
					.map(dia => parseInt(dia, 10))
					.filter(dia => dia >= 1 && dia <= 7)
					.map(dia => this.diasSemana[dia - 1]);
				if(etiquetas.length === 0) return '';
				if(etiquetas.length === 1) return etiquetas[0];
				return etiquetas.slice(0, -1).join(', ') + ' y ' + etiquetas[etiquetas.length - 1];
			},
			descripcionPromocionDia(promo){
				let tipo = promo.tipo_descuento || promo.tipo;
				let valor = promo.valor_descuento !== undefined ? promo.valor_descuento : promo.valor;
				if(tipo === 'combo') return 'Promoción ' + valor;
				if(tipo === 'porcentaje') return 'Porcentaje ' + valor + '%';
				if(tipo === 'monto') return 'Monto fijo S/ ' + valor;
				if(tipo === 'umbral_monto' || tipo === 'umbral_porcentaje'){
					let partes = this.parsearUmbral(valor);
					return tipo === 'umbral_porcentaje'
						? 'Mín. S/ ' + (partes[0] ?? '') + ' → ' + (partes[1] ?? '') + '%'
						: 'Mín. S/ ' + (partes[0] ?? '') + ' → S/ ' + (partes[1] ?? '');
				}
				return '';
			},
			cargarDescuentosTour(){
				// Usa funcionesDescuento.php en el servidor (Descuentos.php -> descuentosTour):
				// descuento vigente del paquete (individual o por alcance) y sus descuentos individuales
				axios.post(this.servidor + 'Descuentos.php', {
					pedir:'descuentosTour',
					id_tour: this.idGlobal
				})
				.then( respuesta =>{
					this.descuentoAplicado = respuesta.data?.aplicado || null;
					let index = this.todosTours.findIndex( tour => tour.id === this.idGlobal );
					if(index != -1){
						this.todosTours[index].descuentos = respuesta.data?.individuales || [];
					}
				})
				.catch( error =>{ console.log( error ) });
			}
		},
		computed: {
			esUmbralPromocionDia() {
				return this.nuevaPromocionDia.tipo === 'umbral_monto' || this.nuevaPromocionDia.tipo === 'umbral_porcentaje';
			},
			simboloPromocionDia() {
				return this.nuevaPromocionDia.tipo === 'porcentaje' ? '%' : 'S/';
			},
			simboloUmbralPromocionDia() {
				return this.nuevaPromocionDia.tipo === 'umbral_porcentaje' ? '%' : 'S/';
			},
			todosDescuentos() {
				let item = this.todosTours.find( tour => tour.id === this.idGlobal );
				return item?.descuentos || [];
			},
			promocionesDia() {
				return this.todosDescuentos.filter(descuento => this.esDescuentoPorDia(descuento));
			},
			descuentosIndividuales() {
				return this.todosDescuentos.filter(descuento => !this.esDescuentoPorDia(descuento));
			}
		}
	}).mount('#app');

	window.vueApp = app;
</script>
</body>
</html>