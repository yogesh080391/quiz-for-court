let conclusion;
let introduction;
let introduction_spanish;
let conclusion_spanish;


ClassicEditor.create( document.querySelector( '#conclusion' ), {
	toolbar:[
		'heading',
		'|',
		'bold',
		'italic',
		'|',
		'bulletedList',
		'numberedList',
		'|',
		'insertTable',
		'|',
		'imageUpload',
		'|',
		'undo',
		'redo'
	]
})
.then( editor => {
	conclusion = editor;
})
.catch( err => {

});

ClassicEditor.create( document.querySelector( '#conclusion_spanish' ), {
	toolbar:[
		'heading',
		'|',
		'bold',
		'italic',
		'|',
		'bulletedList',
		'numberedList',
		'|',
		'insertTable',
		'|',
		'imageUpload',
		'|',
		'undo',
		'redo'
	]
})
.then( editor => {
	conclusion_spanish = editor;
})
.catch( err => {

});

ClassicEditor.create( document.querySelector( '#introduction' ), {
	toolbar:[
		'heading',
		'|',
		'bold',
		'italic',
		'|',
		'bulletedList',
		'numberedList',
		'|',
		'insertTable',
		'|',
		'imageUpload',
		'|',
		'undo',
		'redo'
	]
})
.then( editor => {
	introduction = editor;
})
.catch( err => {

});

ClassicEditor.create( document.querySelector( '#introduction_spanish' ), {
	toolbar:[
		'heading',
		'|',
		'bold',
		'italic',
		'|',
		'bulletedList',
		'numberedList',
		'|',
		'insertTable',
		'|',
		'imageUpload',
		'|',
		'undo',
		'redo'
	]
})
.then( editor => {
	introduction_spanish = editor;
})
.catch( err => {

});

ClassicEditor.create(document.querySelector( '.editor' ),{
    toolbar:[
        'heading', '|',
        'alignment', '|',
		'bold', 'italic', 'strikethrough', 'underline', 'subscript', 'superscript', '|',
		'link', '|',
		'bulletedList', 'numberedList', 'todoList',
		'-', // break point
		'fontfamily', 'fontsize', 'fontColor', 'fontBackgroundColor', '|',
		'code', 'codeBlock', '|',
		'insertTable', '|',
		'outdent', 'indent', '|',
		'undo', 'redo'
    ]
})
.then( editor => {
    window.editor = editor;
} )
.catch( err => {

} );

jQuery(document).ready(function($){
	const $viewBtn = $('#view-followup-email');
    const $modal = $('#followup-email-modal');
    const $overlay = $('#modal-overlay');
    const $closeBtn = $('#close-followup-email');
	const $countyModal = $('#change-county-modal');

    $viewBtn.on('click', function(e) {
        e.preventDefault();
        $modal.show();
        $overlay.show();
    });

    $closeBtn.on('click', closeModal);
    $overlay.on('click', closeModal);

    function closeModal() {
        $modal.hide();
		$countyModal.hide();
        $overlay.hide();
    }

	const $changeCounty = $('.change-county');
    const $changeCloseBtn = $('#close-change-county');

    $changeCounty.on('click', function(e) {
        e.preventDefault();
        $countyModal.show();
        $overlay.show();
    });

    $changeCloseBtn.on('click', closeModal);
    $overlay.on('click', closeModal);

    jQuery(document).on("change",".import_quiz select[name='product_id']",function(event){
		event.preventDefault();
        var product_id = jQuery(this).val();
        window.location.href = admin_url+`?page=qfc-import&product_id=`+product_id;
	});

	jQuery("body").on("change","#quiz-add-form select[name='product_id']",function(){

		var product_id = jQuery(this).val();
		if(product_id!=""){

			jQuery.ajax({
				url:url.ajax,
				type:"POST",
				dataType : "json",
				data:{action:"getVariations","product_id":product_id},
				beforeSend:function(){
					jQuery("#quiz-add-form select[name='variation_id']").html('<option value="">Loading...</option>');
				},
				success:function(response){
					if(response.success){

						var variations = response.data.variations;
	                    var variationOptions = '<option value="">Select Hour</option>';

	                    variations.forEach(function (item) {
	                        variationOptions += '<option value="' + item.id + '">' + item.title + '</option>';
	                    });

	                    jQuery("#quiz-add-form select[name='variation_id']").html(variationOptions);
					}
				}
			})
		}
	});

	jQuery("body").on("change",".question-form select[name='product_id']",function(){

		var product_id = jQuery(this).val();

		if(product_id!=""){

			jQuery.ajax({
				url:url.ajax,
				type:"POST",
				dataType : "json",
				data:{action:"getOption","product_id":product_id},
				beforeSend:function(){},
				success:function(response){
					if(response.count>0){
						introduction.setData(response.data.introduction);
						conclusion.setData(response.data.conclusion);
						introduction_spanish.setData(response.data.introduction_spanish);
						conclusion_spanish.setData(response.data.conclusion_spanish);
						jQuery("input[name='id']").val(response.data.id)
						jQuery("textarea[name='certificate_content']").val(response.data.certificate_content)
					}
					else{
						introduction.setData('');
						conclusion.setData('');
						introduction_spanish.setData('');
						conclusion_spanish.setData('');
						jQuery("input[name='id']").val('')
						jQuery("textarea[name='certificate_content']").val('');
					}
				}
			})
		}
	});

	jQuery("body").on("input", "textarea[word-limit=true]", function() {
		thisMax = parseInt(jQuery(this).attr("max-words"));
		// Create array of words, skipping the blanks
		var removedBlanks = [];
		removedBlanks = jQuery(this).val().split(/\s+/).filter(Boolean);
		// Get word count
		var wordCount = removedBlanks.length;
		// Remove extra words from string if over word limit
		if (wordCount > thisMax) {
			// Trim string, use slice to get the first 'n' values
			var trimmed = removedBlanks.slice(0, thisMax ).join(" ");
			// Add space to ensure further typing attempts to add a new word (rather than adding to penultimate word)
			jQuery(this).val(trimmed + " ");
			jQuery(this).parent().children(".writing_error").text("Word count over " + thisMax + ".");
		}
		else{
			jQuery(this).parent().children(".writing_error").text("");
		}
	});

    var admin_url = url.admin; // Pass the admin URL to the script

    jQuery('.study-material select[name="product_id"]').change(function(event) {

        event.preventDefault();

        var product_id = jQuery(this).val();

        window.location.href = admin_url+`?page=qfc-study-material&product_id=`+product_id;

    });

    jQuery('#remove_study_materials').click(function(event) {

		event.preventDefault();

        if(jQuery('.study-material-data tbody tr').length>1) jQuery('.study-material-data tbody tr:last').remove();

    });

    jQuery('#add_study_materials').click(function(event) {

		event.preventDefault();
        var i = $('.study-material-data tbody tr').length; // Get the number of existing rows

        jQuery('.study-material-data tbody').append(
            `<tr>
                <td><input type="text" name="study_materials[${i}][material_title]" required ></td>
                <td><input type="url" name="study_materials[${i}][material_url]" required></td>
            </tr>`
        );
    });

	jQuery(`#change-county-btn`).click(function(e){

		e.preventDefault();
		var self = jQuery(this);
		var closest = self.closest('#change-county-content');
		self.attr("disabled",true);

		jQuery.ajax({
			url: url.ajax, 
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'change_county',
				line_item_id: closest.find('input[name="line_item_id"]').val(),
				County: closest.find('select[name="County"]').val(),
				order_id: closest.find('input[name="order_id"]').val(),
				current_county: closest.find('input[name="current_county"]').val(),
				notify_certificate_email: closest.find('input[name="notify-certificate-email"]').is(':checked') ? 1 : 0
			},
			success: function (response) {
				if (response.status) {
					closest.prepend('<p style=\"color:green;\">' + response.message + '</p>');
				} else {
					closest.prepend('<p style=\"color:red;\">' + response.message + '</p>');
				}
				self.attr("disabled",false);
				setTimeout(function(){
					window.location.reload()
				}, 5000);
			},
			error: function () {

			},
		});
	});
});