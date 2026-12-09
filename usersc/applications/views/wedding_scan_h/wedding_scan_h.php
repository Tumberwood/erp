<?php
    require_once '../../../../users/init.php';
    require_once $abs_us_root.$us_url_root.'users/includes/template/prep.php';
    if (!securePage($_SERVER['PHP_SELF'])) {
        die();
    }
?>

<?php
	$nama_tabel       = 'wedding_scan_h';
    $nama_tabels_d 	= [];
    $nama_tabels_d[0] = 'wedding_scan_d';
?>

<!-- begin content here -->
<div class="row">
    <div class="col-lg-4 col-md-4 col-sm-12 col-xs-12 p-w-xs">
		<div class="ibox ">
			<div class="ibox-content">

				<div class="modal" id="modalSFwedding_scan_h" tabindex="-1" role="dialog" aria-hidden="true">
					<div class="modal-dialog modal-lg">
						<div class="modal-content animated bounceInRight">
							<form class="form-horizontal" id="frmFilter">
								<div class="modal-header">
									<h4 class="modal-title">Filter</h4>
								</div>
								<div class="modal-body">
									<div class="form-group row">
										<label class="col-lg-2 col-form-label">Periode</label>
										<div class="col-lg-5">
											<div class="input-group input-daterange" id="periode">
												<input type="text" id="start_date" class="form-control">
												<div class="input-group-addon">
													<span class="fa fa-calendar"></span>
												</div>
												<input type="text" id="end_date" class="form-control">
											</div>
										</div>
									</div>
								</div>
								<div class="modal-footer">
									<button type="button" class="btn btn-warning" data-dismiss="modal">Close</button>
									<button class="btn btn-primary" type="submit">Submit</button>
								</div>
							</form>
						</div>
					</div>
				</div>

				<div class="table-responsive">
                    <table id="tblwedding_scan_h" class="table table-striped table-bordered table-hover nowrap" width="100%">
                        <thead>
                            <tr>
								<th>ID</th>
								<th data-i18n="Tanggal"></th>
								<th data-i18n="Acara"></th>
								<th data-i18n="Jam"></th>
								<th data-i18n="Tempat"></th>
                                <th data-i18n="Mempelai Pria"></th>
                                <th data-i18n="Mempelai Wanita"></th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

	<div class="col-lg-8 col-md-8 col-sm-12 col-xs-12 p-w-xs">
		<div class="tabs-container">
			<ul class="nav nav-tabs" role="tablist">
				<li><a class="nav-link active" data-toggle="tab" href="#tabwedding_scan_d_1"> Peserta</a></li>
			</ul>
			<div class="tab-content">
				<div role="tabpanel" id="tabwedding_scan_d_1" class="tab-pane active">
					<div class="panel-body">
						<div class="mb-2" style="margin-bottom:15px;">
							<button type="button" class="btn btn-primary" id="btnCetakQrSemua">
								<i class="fa fa-print"></i> Cetak Semua QR Wedding
							</button>
							<small class="text-muted" style="display:block;margin-top:6px;">
								Pilih wedding pada tabel sebelah kiri, lalu cetak seluruh QR tamu yang terdaftar pada wedding tersebut.
							</small>
						</div>
						<div class="table-responsive">
							<table id="tblwedding_scan_d" class="table table-striped table-bordered table-hover nowrap" width="100%">
								<thead>
									<tr>
										<th>ID</th>
										<th>id_wedding_scan_h</th>
										<th data-i18n="Nama Tamu"></th>
										<th data-i18n="No Whatsapp"></th>
										<th data-i18n="Email"></th>
										<th data-i18n="Tanggal Jam Datang"></th>
										<th data-i18n="Keterangan"></th>
									</tr>
								</thead>
							</table>
						</div> <!-- end of table -->

					</div>
				</div>
			</div>

		</div>
	</div> <!-- end of right col -->

</div> <!-- end of row -->

<?php
	require_once $abs_us_root . $us_url_root . 'usersc/templates/' . $settings->template . '/template_modal_log.php';
	require_once $abs_us_root . $us_url_root . 'usersc/templates/' . $settings->template . '/template_modal_dt_fs.php';
?>

<!-- BEGIN JS -->
<?php 
	require_once $abs_us_root . $us_url_root . 'usersc/templates/' . $settings->template . '/template_js_load.php';
	require_once $abs_us_root . $us_url_root . 'usersc/templates/' . $settings->template . '/template_js_setup.php';
	require_once $abs_us_root . $us_url_root . 'usersc/templates/' . $settings->template . '/template_js_datatables_load.php'; 
?>

<script src="<?=$us_url_root?>usersc/helpers/general_fn.js"></script>
<script src="<?=$us_url_root?>usersc/helpers/validation_fn.js"></script>
<script src="<?=$us_url_root?>usersc/helpers/hakaksescrud_hd_fn2.js"></script>
<script src="<?=$us_url_root?>usersc/helpers/language.js"></script>

<?php require_once $abs_us_root . $us_url_root . 'usersc/applications/views/wedding_scan_h/fn/wedding_scan_h_fn.php'; ?>

<!-- Library pembuat QR Code untuk kartu undangan -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<!-- BEGIN javascript here -->
<script type="text/javascript">
	cekNotification();
	// ------------- default variable, do not erase
	var edtwedding_scan_h, tblwedding_scan_h, show_deleted_wedding_scan_h = 0, id_wedding_scan_h;
	var edtwedding_scan_d, tblwedding_scan_d, show_deleted_wedding_scan_d = 0, id_wedding_scan_d;
	// ------------- end of default variable

	/*
	 * QR Code berisi ID numerik wedding_scan_d.id saja.
	 * Ini sengaja disamakan dengan Flutter:
	 * GuestStore.findGuest() mencari QR berdasarkan ID tamu.
	 */
	function escapeHtmlQr(value) {
		return String(value == null ? '' : value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function getWeddingTitleForQr() {
		var selected = tblwedding_scan_h.row({ selected: true }).data();

		if (!selected) {
			return 'Wedding ID ' + (id_wedding_scan_h || '');
		}

		var pria = selected.wedding_scan_h.nama_pria || '';
		var wanita = selected.wedding_scan_h.nama_wanita || '';

		return (pria + ' & ' + wanita).replace(/^ & | & $/g, '') ||
			('Wedding ID ' + selected.wedding_scan_h.id);
	}

	function printWeddingQrCards(guests, title) {
		if (typeof QRCode === 'undefined') {
			toastr.error('Library QR Code belum berhasil dimuat. Periksa koneksi internet lalu muat ulang halaman.');
			return;
		}

		if (!guests || guests.length === 0) {
			toastr.warning('Tidak ada data tamu untuk dicetak.');
			return;
		}

		// Buka jendela cetak langsung dari aksi klik agar tidak diblokir browser.
		var printWindow = window.open('', '_blank');

		if (!printWindow) {
			toastr.error('Jendela cetak diblokir browser. Izinkan pop-up untuk situs ini.');
			return;
		}

		var validGuests = [];
		var seenIds = {};

		guests.forEach(function(row) {
			var detail = row.wedding_scan_d || row;
			var guestId = String(detail.id || '').trim();
			var guestName = String(detail.nama || '').trim();

			if (!/^\d+$/.test(guestId) || seenIds[guestId]) {
				return;
			}

			seenIds[guestId] = true;
			validGuests.push({
				id: guestId,
				nama: guestName || ('Tamu ' + guestId)
			});
		});

		if (validGuests.length === 0) {
			printWindow.close();
			toastr.warning('Data ID tamu tidak valid atau belum tersedia.');
			return;
		}

		var qrHolder = document.createElement('div');
		qrHolder.style.position = 'absolute';
		qrHolder.style.left = '-10000px';
		qrHolder.style.top = '0';
		document.body.appendChild(qrHolder);

		var cards = [];

		validGuests.forEach(function(guest) {
			var qrElement = document.createElement('div');
			qrHolder.appendChild(qrElement);

			// Payload hanya ID detail numerik agar kompatibel dengan Flutter.
			new QRCode(qrElement, {
				text: guest.id,
				width: 180,
				height: 180,
				correctLevel: QRCode.CorrectLevel.H
			});

			var canvas = qrElement.querySelector('canvas');
			var img = qrElement.querySelector('img');
			var qrDataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');

			if (qrDataUrl) {
				cards.push(
					'<div class="qr-card">' +
						'<div class="guest-name">' + escapeHtmlQr(guest.nama) + '</div>' +
						'<img class="qr-image" src="' + qrDataUrl + '" alt="QR ' + escapeHtmlQr(guest.id) + '">' +
						'<div class="guest-id">ID Tamu: ' + escapeHtmlQr(guest.id) + '</div>' +
					'</div>'
				);
			}
		});

		document.body.removeChild(qrHolder);

		if (cards.length === 0) {
			printWindow.close();
			toastr.error('QR Code gagal dibuat.');
			return;
		}

		var printHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8">' +
			'<title>Cetak QR Code - ' + escapeHtmlQr(title) + '</title>' +
			'<style>' +
			'@page{size:A4 portrait;margin:12mm;}' +
			'*{box-sizing:border-box;}' +
			'body{font-family:Arial,sans-serif;color:#222;margin:0;}' +
			'.header{text-align:center;margin-bottom:18px;border-bottom:1px solid #ddd;padding-bottom:12px;}' +
			'.header h2{font-size:18px;margin:0 0 5px;}' +
			'.header p{font-size:11px;margin:0;color:#666;}' +
			'.qr-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;}' +
			'.qr-card{border:1px solid #bbb;border-radius:6px;min-height:225px;padding:12px 6px;text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center;break-inside:avoid;page-break-inside:avoid;}' +
			'.guest-name{font-size:13px;font-weight:bold;min-height:32px;display:flex;align-items:center;justify-content:center;margin-bottom:5px;}' +
			'.qr-image{width:150px;height:150px;object-fit:contain;}' +
			'.guest-id{font-size:10px;color:#555;margin-top:5px;}' +
			'@media print{.no-print{display:none!important;}}' +
			'</style></head><body>' +
			'<div class="header"><h2>' + escapeHtmlQr(title) + '</h2>' +
			'<p>QR Code Undangan | Total tamu: ' + cards.length + '</p></div>' +
			'<div class="qr-grid">' + cards.join('') + '</div>' +
			'<script>window.onload=function(){setTimeout(function(){window.print();},500);};<\/script>' +
			'</body></html>';

		printWindow.document.open();
		printWindow.document.write(printHtml);
		printWindow.document.close();
	}

	function getSelectedWeddingGuests() {
		if (!id_wedding_scan_h) {
			toastr.warning('Pilih data wedding terlebih dahulu pada tabel sebelah kiri.');
			return [];
		}

		var selectedHeaderId = String(id_wedding_scan_h);
		var allRows = tblwedding_scan_d.rows().data().toArray();

		// Ambil hanya detail tamu yang foreign key-nya sama dengan ID header terpilih.
		return allRows.filter(function(row) {
			var detail = row.wedding_scan_d || row;
			return String(detail.id_wedding_scan_h || '') === selectedHeaderId;
		});
	}

	// get tableRelation
	tableRelation('wedding_scan_h');

	$(document).ready(function() {
		$('#btnCetakQrSemua').on('click', function() {
			var allGuests = getSelectedWeddingGuests();

			if (allGuests.length === 0) {
				toastr.warning('Tidak ada data tamu pada wedding yang dipilih.');
				return;
			}

			printWeddingQrCards(allGuests, getWeddingTitleForQr());
		});

		start_date = moment($('#start_date').val(), 'DD MMM YYYY').format('YYYY-MM-DD');
		end_date = moment($('#end_date').val(), 'DD MMM YYYY').format('YYYY-MM-DD');
		
		// BEGIN wedding_scan_h
		edtwedding_scan_h = new $.fn.dataTable.Editor( {
			ajax: {
				url: "../../models/wedding_scan_h/wedding_scan_h.php",
				type: 'POST',
				data: function (d){
					d.show_deleted_wedding_scan_h = show_deleted_wedding_scan_h;
					d.start_date = start_date;
					d.end_date = end_date;
				}
			},
			table: "#tblwedding_scan_h",
			fields: [ 
				{
					label: "wedding_scan_h.start_at",
					name: "wedding_scan_h.start_at",
					type: "hidden"
				},	
				{
					label: "wedding_scan_h.finish_at",
					name: "wedding_scan_h.finish_at",
					type: "hidden"
				},	
				{
					label: "nama_tabel",
					name: "nama_tabel",
					def: "wedding_scan_h",
					type: "hidden"
				},	
				{
					label: "wedding_scan_h.transaction_state",
					name: "wedding_scan_h.transaction_state",
					type: "hidden",
					def: 0
				},
				{
					label: getTranslation('Acara') + " <sup class='text-danger'>*<sup>",
					name: "wedding_scan_h.acara"
				}, 	
				{
					label: getTranslation('Mempelai Pria') + " <sup class='text-danger'>*<sup>",
					name: "wedding_scan_h.nama_pria"
				}, 	
				{
					label: getTranslation('Mempelai Wanita') + " <sup class='text-danger'>*<sup>",
					name: "wedding_scan_h.nama_wanita"
				}, 	
				{
					label: getTranslation('Tempat') + " <sup class='text-danger'>*<sup>",
					name: "wedding_scan_h.tempat"
				}, 	
				{
					label: "Tanggal<sup class='text-danger'>*<sup>",
					name: "wedding_scan_h.tanggal",
					type: "datetime",
					def: function () { 
						return new Date(); 
					},
					opts:{
						minDate: new Date('1900-01-01'),
						firstDay: 0
					},
					format: 'DD MMM YYYY'
				},
				{
					label: "Jam<sup class='text-danger'>*<sup>",
					name: "wedding_scan_h.jam",
					type: "datetime",
					def: function () { 
						return new Date(); 
					},
					opts:{
						minDate: new Date('1900-01-01'),
						firstDay: 0
					},
					format: 'HH:mm'
				},
			]
		} );
		
		edtwedding_scan_h.on( 'preOpen', function( e, mode, action ) {
			start_at = moment().format('YYYY-MM-DD HH:mm:ss');
			edtwedding_scan_h.field('wedding_scan_h.start_at').val(start_at);

			if(action == 'create'){
				tblwedding_scan_h.rows().deselect();
			}
		});

		edtwedding_scan_h.on("open", function (e, mode, action) {
			$(".modal-dialog").addClass("modal-lg");
			edtFormButtonSaveConfirmHD();
		});
		
		edtwedding_scan_h.on( 'preSubmit', function (e, data, action) {
			if(action != 'remove'){

				acara = edtwedding_scan_h.field('wedding_scan_h.acara').val();
				nama_pria = edtwedding_scan_h.field('wedding_scan_h.nama_pria').val();
				nama_wanita = edtwedding_scan_h.field('wedding_scan_h.nama_wanita').val();
				tempat = edtwedding_scan_h.field('wedding_scan_h.tempat').val();
				tanggal = edtwedding_scan_h.field('wedding_scan_h.tanggal').val();
				jam = edtwedding_scan_h.field('wedding_scan_h.jam').val();

				validasiRequired(
					edtwedding_scan_h,
					'wedding_scan_h',
					{
						'acara': acara,
						'nama_pria': nama_pria,
						'nama_wanita': nama_wanita,
						'tempat': tempat,
						'tanggal': tanggal,
						'jam': jam,
					}
				);
			}
			
			if ( edtwedding_scan_h.inError() ) {
				return false;
			}
		});

		edtwedding_scan_h.on('initSubmit', function(e, action) {
			finish_at = moment().format('YYYY-MM-DD HH:mm:ss');
			edtwedding_scan_h.field('wedding_scan_h.finish_at').val(finish_at);
		});
		
		edtwedding_scan_h.on( 'postSubmit', function (e, json, data, action, xhr) {
			// event setelah Create atau Edit, dibedakan dari parameter action
			// action : "create" | "edit"
			// do something
		} );

		edtwedding_scan_h.on( 'close', function () {
			edtwedding_scan_h.enable();
		} );
		
		tblwedding_scan_h = $('#tblwedding_scan_h').DataTable( {
			dom: domPQ,
			searchPanes:{
				layout: 'columns-4',
			},
			ajax: {
				url: "../../models/wedding_scan_h/wedding_scan_h.php",
				type: 'POST',
				data: function (d){
					d.show_deleted_wedding_scan_h = show_deleted_wedding_scan_h;
					d.start_date = start_date;
					d.end_date = end_date;
				}
			},
			order: [[ 0, "desc" ]],
			columnDefs:[
				{
					searchPanes:{
						show: true,
					},
					targets: [1,2,3]
				},
				{
					searchPanes:{
						show: false,
					},
					targets: '_all'
				}
			],
			columns: [
				{ data: "wedding_scan_h.id",visible:false },
				{ data: "wedding_scan_h.acara" },
				{ data: "wedding_scan_h.tanggal" },
				{ data: "wedding_scan_h.jam" },
				{ data: "wedding_scan_h.tempat" },
				{ data: "wedding_scan_h.nama_pria" },
				{ data: "wedding_scan_h.nama_wanita" },
			],
			buttons: [

				// BEGIN breaking generate button
				<?php
					$id_table    = 'id_wedding_scan_h';
					$table       = 'tblwedding_scan_h';
					$edt         = 'edtwedding_scan_h';
					$show_status = '_wedding_scan_h';
					$table_name  = $nama_tabel;

					$arr_buttons_tools 		= ['show_hide','copy','excel','colvis'];
					$arr_buttons_tools2 	= ['sf', 'sp', 'sb'];
					$arr_buttons_action 	= ['create', 'edit', 'remove_hd', 'confirm', 'nonaktif_hd', 'close', 'view', 'log','noaction'];
					include $abs_us_root.$us_url_root. 'usersc/helpers/button_fn_generate.php'; 
				?>
				// END breaking generate button
			],
			initComplete: function() {
				this.api().searchPanes.rebuildPane();
			},
			rowCallback: function( row, data, index ) {
				if ( data.wedding_scan_h.transaction_state == -9 ) {
					$('td', row).addClass('text-danger');
				}else if ( data.wedding_scan_h.transaction_state == 0 ) {
					$('td', row).addClass('text-warning');
				}
			}
		} );

		tblwedding_scan_h.searchPanes.container().appendTo('#spwedding_scan_h');
		tblwedding_scan_h.searchBuilder.container().appendTo( '#sbwedding_scan_h' );
		
		tblwedding_scan_h.on( 'init', function () {
			// atur hak akses
			tbl_details = [tblwedding_scan_d];
			CekInitHeaderHD(tblwedding_scan_h, tbl_details);
		} );
		
		tblwedding_scan_h.on( 'select', function( e, dt, type, indexes ) {
			// set variable standar framework
			siVarSet('wedding_scan_h');
			
			// atur hak akses
			tbl_details = [tblwedding_scan_d];
			CekSelectHeaderHD(tblwedding_scan_h, tbl_details);

		} );
		
		tblwedding_scan_h.on( 'deselect', function () {
			// reset variable standar framework
			siVarReset('wedding_scan_h');

			// atur hak akses
			tbl_details = [tblwedding_scan_d];
			CekDeselectHeaderHD(tblwedding_scan_h, tbl_details);
		} );
		// END wedding_scan_h

		// BEGIN wedding_scan_d
		edtwedding_scan_d = new $.fn.dataTable.Editor( {
			ajax: {
				url: "../../models/wedding_scan_h/wedding_scan_d.php",
				type: 'POST',
				data: function (d){
					d.show_deleted_wedding_scan_d = show_deleted_wedding_scan_d;
					d.id_wedding_scan_h = id_wedding_scan_h;
				}
			},
			table: "#tblwedding_scan_d",
			formOptions: {
				main: {
					focus: 3
				}
			},
			fields: [ 
				{
					label: "wedding_scan_d.start_at",
					name: "wedding_scan_d.start_at",
					type: "hidden"
				},	
				{
					label: "wedding_scan_d.finish_at",
					name: "wedding_scan_d.finish_at",
					type: "hidden"
				},	
				{
					label: "nama_tabel",
					name: "nama_tabel",
					def: "wedding_scan_d",
					type: "hidden"
				},	
				{
					label: "wedding_scan_d.transaction_state",
					name: "wedding_scan_d.transaction_state",
					type: "hidden",
					def: 0
				},	
				{
					label: "id_wedding_scan_h",
					name: "wedding_scan_d.id_wedding_scan_h",
					type: "hidden"
				},	
				{
					label: getTranslation('Nama Tamu') + " <sup class='text-danger'>*<sup>",
					name: "wedding_scan_d.nama"
				}, 	 	
				{
					// label: getTranslation('No Whatsapp') + " <sup class='text-danger'>*<sup>",
					label: getTranslation('No Whatsapp'),
					name: "wedding_scan_d.no_wa"
				}, 	 	
				{
					// label: getTranslation('Email') + " <sup class='text-danger'>*<sup>",
					label: getTranslation('Email'),
					name: "wedding_scan_d.email"
				}, 	 	
				{
					label: getTranslation('notes') + " <sup class='text-danger'>*<sup>",
					name: "wedding_scan_d.keterangan",
					type: "textarea"
				}
			]
		} );
			
		edtwedding_scan_d.on( 'preOpen', function( e, mode, action ) {
			edtwedding_scan_d.field('wedding_scan_d.id_wedding_scan_h').val(id_wedding_scan_h);
			
			start_at = moment().format('YYYY-MM-DD HH:mm:ss');
			edtwedding_scan_d.field('wedding_scan_d.start_at').val(start_at);
			
			if(action == 'create'){
				tblwedding_scan_d.rows().deselect();
			}
		});

		edtwedding_scan_d.on("open", function (e, mode, action) {
			$(".modal-dialog").addClass("modal-lg");
			$('div.DTE_Form_Buttons button:eq(2)').hide();
		});
		
		edtwedding_scan_d.on( 'preSubmit', function (e, data, action) {
			if(action != 'remove'){

				nama = edtwedding_scan_d.field('wedding_scan_d.nama').val();
				no_wa = edtwedding_scan_d.field('wedding_scan_d.no_wa').val();
				email = edtwedding_scan_d.field('wedding_scan_d.email').val();
				keterangan = edtwedding_scan_d.field('wedding_scan_d.keterangan').val();

				validasiRequired(
					edtwedding_scan_d,
					'wedding_scan_d',
					{
						'nama': nama,
						// 'no_wa': no_wa,
						// 'email': email,
						'keterangan': keterangan,
					}
				);

				validasiUnique(
					action,
					edtwedding_scan_d,
					'wedding_scan_d',
					'nama',
					'nama',
					'"'+nama+'"',
					id_wedding_scan_d
				);

			}
			
			if ( edtwedding_scan_d.inError() ) {
				return false;
			}
		});

		edtwedding_scan_d.on('initSubmit', function(e, action) {
			finish_at = moment().format('YYYY-MM-DD HH:mm:ss');
			edtwedding_scan_d.field('wedding_scan_d.finish_at').val(finish_at);
		});
			
		edtwedding_scan_d.on( 'postSubmit', function (e, json, data, action, xhr) {
			// event setelah Create atau Edit, dibedakan dari parameter action
			// action : "create" | "edit"
			// do something
		} );

		edtwedding_scan_d.on( 'close', function () {
			edtwedding_scan_d.enable();
		} );
		
		tblwedding_scan_d = $('#tblwedding_scan_d').DataTable( {
			ajax: {
				url: "../../models/wedding_scan_h/wedding_scan_d.php",
				type: 'POST',
				data: function (d){
					d.show_deleted_wedding_scan_d = show_deleted_wedding_scan_d;
					d.id_wedding_scan_h = id_wedding_scan_h;
				}
			},
			order: [[ 2, "desc" ]],
			columns: [
				{ data: "wedding_scan_d.id",visible:false },
				{ data: "wedding_scan_d.id_wedding_scan_h",visible:false },
				{ data: "wedding_scan_d.nama" },
				{ data: "wedding_scan_d.no_wa" },
				{ data: "wedding_scan_d.email" },
				{ data: "wedding_scan_d.tanggaljam_datang" },
				{ data: "wedding_scan_d.keterangan" },
			],
			buttons: [
				// BEGIN breaking generate button
				<?php
					$id_table    = 'id_wedding_scan_d';
					$table       = 'tblwedding_scan_d';
					$edt         = 'edtwedding_scan_d';
					$show_status = '_wedding_scan_d';
					$table_name  = $nama_tabels_d[0];

					$arr_buttons_tools 		= ['show_hide','copy','excel','colvis'];
					$arr_buttons_tools2 	= [];
					$arr_buttons_action 	= ['create', 'edit', 'remove','view', 'log','noactionD'];
					include $abs_us_root.$us_url_root. 'usersc/helpers/button_fn_generate.php';
				?>
				// END breaking generate button
			],
			initComplete: function() {
			},
			rowCallback: function( row, data, index ) {
			}
		} );

		tblwedding_scan_d.on( 'draw', function( e, settings ) { 
			// atur hak akses
			CekDrawDetailHD( tblwedding_scan_d, 1 );
			CekDrawDetailHDFinal(tblwedding_scan_h);
		} );

		tblwedding_scan_d.on( 'select', function( e, dt, type, indexes ) {
			// set variable standar framework
			siVarSetD('wedding_scan_d');
			
			// atur hak akses
			CekSelectDetailHD( tblwedding_scan_d );
		} );

		tblwedding_scan_d.on( 'deselect', function() {
			// reset variable standar framework
			siVarResetD('wedding_scan_d');
			
			// atur hak akses
			CekDeselectDetailHD( tblwedding_scan_d );
		} );
		// END wedding_scan_d

		$("#frmFilter").submit(function(e) {
			e.preventDefault();
		}).validate({
			rules: {
			},
			submitHandler: function(frmFilter) {
				start_date = moment($('#start_date').val(), 'DD MMM YYYY').format('YYYY-MM-DD');
				end_date = moment($('#end_date').val(), 'DD MMM YYYY').format('YYYY-MM-DD');
				toastr["info"]("Processing ...</br> Jangan tutup halaman sampai notifikasi ini hilang!","INFO")
				tblwedding_scan_h.rows().deselect();
				tblwedding_scan_h.ajax.reload(function ( json ) {
				toastr.remove();
				toastr["success"]("Load data berhasil","INFO")
				$('#modalSFwedding_scan_h').modal('toggle');
			}, false);
				return false;
			}
		});

	} );// end of document.ready
	
</script>

<!-- END javascript here -->

<!-- end content here -->

<!-- do not erase -->
<?php require_once $abs_us_root.$us_url_root.'users/includes/html_footer.php'; ?>
