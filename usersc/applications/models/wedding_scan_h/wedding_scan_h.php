<?php
	include_once( "../../../../users/init.php" );
	include_once( "../../../../usersc/lib/DataTables.php" );
	include_once( "../../../../usersc/vendor/autoload.php");
	include_once( "../../../helpers/hakakses_s_fn.php" );
	include_once( "../../../helpers/SolusiIndonesiaUtilities.php" );
	
	use
		DataTables\Editor,
		DataTables\Editor\Field,
		DataTables\Editor\Format,
		DataTables\Editor\Mjoin,
		DataTables\Editor\Options,
		DataTables\Editor\Upload,
		DataTables\Editor\Validate,
		DataTables\Editor\ValidateOptions,
		DataTables\Editor\SearchPaneOptions,
		DataTables\Editor\Query,
		DataTables\Editor\Result;

	use 
		Carbon\Carbon;
	
	$editor = Editor::inst( $db, 'wedding_scan_h' )
		->debug(true)
		->fields(
			Field::inst( 'wedding_scan_h.id' ),
			Field::inst( 'wedding_scan_h.kode' )
				->setFormatter( function ( $val ) {
					return strtoupper($val);
				} ),
			Field::inst( 'wedding_scan_h.nama' )
				->setFormatter( function ( $val ) {
					return ucwords($val);
				} ),
			Field::inst( 'wedding_scan_h.keterangan' ),
			Field::inst( 'wedding_scan_h.created_by' ),
			Field::inst( 'wedding_scan_h.transaction_state' ),
			Field::inst( 'wedding_scan_h.approval_state' ),
			Field::inst( 'wedding_scan_h.start_at' ),
			Field::inst( 'wedding_scan_h.finish_at' ),
			Field::inst( 'wedding_scan_h.is_defaultprogram' ),
			Field::inst( 'wedding_scan_h.is_nextprocess' ),
			Field::inst( 'wedding_scan_h.acara' ),
			Field::inst( 'wedding_scan_h.nama_pria' ),
			Field::inst( 'wedding_scan_h.nama_wanita' ),
			Field::inst( 'wedding_scan_h.tempat' ),
			Field::inst( 'wedding_scan_h.jam' )
				->getFormatter( function ( $val, $data, $opts ) {
					if ($val === '00:00:00' || $val === null){
						echo '';
					}else{
						return date( 'H:i', strtotime( $val ) );
					}
				} )
				->setFormatter( 'Format::datetime', array(
					'from' => 'H:i',
					'to' =>   'H:i:s'
				) ),
			Field::inst( 'wedding_scan_h.tanggal' )
				->getFormatter( function ( $val, $data, $opts ) {
					if ($val === '0000-00-00' || $val === null){
						echo '';
					}else{
						return date( 'd M Y', strtotime( $val ) );
					}
				} )
				->setFormatter( 'Format::datetime', array(
					'from' => 'd M Y',
					'to' =>   'Y-m-d'
				) ),
		);
	
	// if($_POST['start_date'] != ''){
	// 	$editor->where( 'wedding_scan_h.tanggal',$_POST['start_date'], '>=' );
	// }
	// if($_POST['end_date'] != ''){
	// 	$editor->where( 'wedding_scan_h.tanggal', $_POST['end_date'], '<=' );
	// }
	
	// do not erase
	// function show / hide inactive document
	if ( $_POST['show_deleted_wedding_scan_h'] == 0){
		$editor
			->where( 'wedding_scan_h.transaction_state', -9, '<>');
	}
	
	include( "wedding_scan_h_extra.php" );

	// BEGIN log
	$nama_table = 'wedding_scan_h';
	include( "../../../helpers/edt_log.php" );
	// END log
	
	$json = $editor
		->process( $_POST )
		->data();

	// debugging hak akses
	$json['hakakses'] = $hakakses;

	echo json_encode( $json );
?>