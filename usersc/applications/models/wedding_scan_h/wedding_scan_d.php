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
	
	if ( ! isset($_POST['id_wedding_scan_h']) || ! is_numeric($_POST['id_wedding_scan_h']) ) {
		echo json_encode( [ "data" => [] ] );
	}else{
		$editor = Editor::inst( $db, 'wedding_scan_d' )
			->debug(true)
			->fields(
				Field::inst( 'wedding_scan_d.id' ),
				Field::inst( 'wedding_scan_d.id_wedding_scan_h' ),
				Field::inst( 'wedding_scan_d.kode' ),
				Field::inst( 'wedding_scan_d.nama' ),
				Field::inst( 'wedding_scan_d.keterangan' ),
				Field::inst( 'wedding_scan_d.created_by' ),
				Field::inst( 'wedding_scan_d.transaction_state' ),
				Field::inst( 'wedding_scan_d.approval_state' ),
				Field::inst( 'wedding_scan_d.start_at' ),
				Field::inst( 'wedding_scan_d.finish_at' ),
				Field::inst( 'wedding_scan_d.is_defaultprogram' ),
				Field::inst( 'wedding_scan_d.email' ),
				Field::inst( 'wedding_scan_d.no_wa' ),
				Field::inst( 'wedding_scan_d.tanggaljam_datang' )
					->getFormatter( 'Format::datetime', array(
						'from' => 'Y-m-d H:i:s',
						'to' =>   'd M Y H:i'
					) )
					->setFormatter( 'Format::datetime', array(
						'from' => 'd M Y H:i',
						'to' =>   'Y-m-d H:i:s'
					) ),
			)
			->where('wedding_scan_d.id_wedding_scan_h',$_POST['id_wedding_scan_h']);
		
		// do not erase
		// function show / hide inactive document
		if ( $_POST['show_deleted_wedding_scan_d'] == 0){
			$editor
				->where( 'wedding_scan_d.transaction_state', -9, '<>');
		}
		
		include( "wedding_scan_d_extra.php" );

		// BEGIN log
		$nama_table = 'wedding_scan_d';
		include( "../../../helpers/edt_log.php" );
		// END log
		
		$json = $editor
			->process( $_POST )
			->data();

		// debugging hak akses
		$json['hakakses'] = $hakakses;

		echo json_encode( $json );

	}
?>