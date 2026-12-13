<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/dataTables.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/responsive.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/select.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/buttons.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/searchPanes.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/searchBuilder.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/scroller.bootstrap4.min.css" rel="stylesheet">

<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/editor/editor.bootstrap4.min.css" rel="stylesheet">
<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/editor/editor.quill.css" rel="stylesheet">

<style>
	/* Tandai field readonly DataTables Editor agar berbeda jelas dari input yang bisa diisi. */
	.DTE .DTE_Field_Type_readonly input,
	.DTE .DTE_Field_Type_readonly textarea,
	.DTE .DTE_Field_InputControl input[readonly],
	.DTE .DTE_Field_InputControl textarea[readonly] {
		-webkit-appearance: none;
		appearance: none;
		background: #e9ecef !important;
		border: 1px solid #cbd2d9 !important;
		border-left: 3px solid #9aa5b1 !important;
		border-radius: 6px !important;
		color: #495057 !important;
		cursor: not-allowed;
		box-shadow: none !important;
		opacity: 1 !important;
	}

	.DTE .DTE_Field_Type_readonly input:focus,
	.DTE .DTE_Field_Type_readonly textarea:focus,
	.DTE .DTE_Field_InputControl input[readonly]:focus,
	.DTE .DTE_Field_InputControl textarea[readonly]:focus {
		background: #e9ecef !important;
		border-color: #cbd2d9 !important;
		border-left-color: #9aa5b1 !important;
		outline: 0;
		box-shadow: none !important;
	}
</style>

<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/datatables.mark.min.css" rel="stylesheet">
