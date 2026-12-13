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
	.DTE_Field_Type_readonly .DTE_Field_InputControl input,
	.DTE_Field_Type_readonly .DTE_Field_InputControl textarea {
		background-color: #f3f5f7 !important;
		border: 1px dashed #aab2bd !important;
		color: #59636e !important;
		cursor: not-allowed;
		box-shadow: none !important;
	}

	.DTE_Field_Type_readonly .DTE_Field_InputControl input:focus,
	.DTE_Field_Type_readonly .DTE_Field_InputControl textarea:focus {
		background-color: #f3f5f7 !important;
		border-color: #aab2bd !important;
		outline: 0;
	}
</style>

<link href="<?=$us_url_root?>usersc/templates/<?=$settings->template?>/assets/css/plugins/DataTables/datatables.mark.min.css" rel="stylesheet">
