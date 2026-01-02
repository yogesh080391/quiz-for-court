jQuery(document).ready(function(){
    function getCookie(name) {
        let match = document.cookie.match(new RegExp("(^| )" + name + "=([^;]+)"));
        if (match) return match[2];
        return null;
    }
    let lang = getCookie("qz_lang");
    
    if (lang === "es") {
        jQuery("#langSwitch").prop("checked", true); 
    } else {
        jQuery("#langSwitch").prop("checked", false);
    }
    
    jQuery(document).on("change","#langSwitch",function(){
        let language = jQuery(this).prop("checked") ? "es" : "en";
        jQuery('.toggle-label').removeClass('es en').addClass(language);
        document.cookie = "qz_lang=" + language + "; path=/; max-age=" + (2 * 60 * 60);
        jQuery('#after_quiz').submit();
    })
    jQuery(document).on('click', '#disclaimer_link', function(){

       jQuery('.disclaimer-column').fadeIn();

    });

    jQuery(document).on('click', '#close_disclaimer', function(){

       jQuery('.disclaimer-column').fadeOut();

    });

    jQuery(document).on('click', '#reattempt_link', function(){

       jQuery('.reattempt-column').fadeIn();

    });

    jQuery(document).on('click', '#close_reattempt', function(){

       jQuery('.reattempt-column').fadeOut();

    });
	
	jQuery(document).on('click', '.download_certificate_img img', function(){

       jQuery('.download_certificate_popup').fadeIn();

    });

    jQuery(document).on('click', '#popup-close', function(){

       jQuery(this).closest('.popup-column').fadeOut();

    });
	

    jQuery(document).on('submit',".next_quiz",function(event){

        event.preventDefault();

        var self = jQuery(this);

        jQuery.ajax({

            type: "POST",

            url: self.attr('action'),

            data: self.serialize(),

            beforeSend: function(xhr){

                self.find('input[type="submit"]').attr("disabled",true);

                //xhr.setRequestHeader('X-WP-Nonce', ajax.nonce);

            },

            success: function (response) { 

                self.find('input[type="submit"]').attr("disabled",false);

                if(response.downloaded==1){

                    // Create a new link element

                    var link = document.createElement('a');

                    // Set the href attribute to the PHP script URL

                    link.href = response.url;

                    link.download = response.name; // Adjust file name as necessary

                    // Append the link to the body (necessary for Firefox)

                    document.body.appendChild(link);

                    // Trigger a click on the link to start the download

                    link.click();

                    // Remove the link from the document

                    document.body.removeChild(link);

                }

                else{

                    window.location.reload();

                }

            }

        });

    })

    jQuery(document).on('click', "#print_certicficate", function (event) {
        event.preventDefault();

        var image = document.getElementById('certicficate_image');
        var printWindow = window.open('', 'Print Window', 'height=600,width=800');

        printWindow.document.write(`
            <html>
            <head>
                <title>Print Window</title>
                <script>
                    window.onafterprint = function () {
                        window.close();
                    };
                </script>
            </head>
            <body style="margin:0">
                <img style="width:100%;" src="${image.src}" />
            </body>
            </html>
        `);

        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    });

    var step = jQuery("#step").val()

    if(step=="conclusion"){

        jQuery("#conclusion").show();

        jQuery('.holder_name_form').show();

		jQuery(`#certificate-holder-label`).show();

        jQuery(`.disclaimer-check`).show();

        jQuery(`#next_quiz input[name="certificate_holder"]`).show();

        setTimeout(function(){

            jQuery(".disclaim-column").fadeIn();

        }, 500);

    }

    else{

        jQuery("#next").show();

        if(document.getElementsByClassName('quiz').length>1 ){ 

            jQuery("#back").show();

        }

    }

    jQuery('.quiz').last().addClass('active_quiz');

    jQuery(".active_quiz").show();

    if(jQuery(`.quiz`).length==1){
        jQuery(`.quiz_main`).addClass("first_step");
    }


    var correctAnswer = "";

    var explanation = "";

    var $id = 1;

    var answersIndex = ["A","B","C","D","E","F"];

    jQuery(document).on('change',".active_quiz input[type='radio']",function(){

        var answer = '';

        // if(jQuery(this).is(":checked")){
        //     answer = jQuery(this).val()
        //     jQuery(".active_quiz .warning").remove();
        //     if(jQuery(this).data('correct')!=1){
        //         jQuery(".active_quiz .explanation .explanation_inner").show();
        //     }
        // }
        if(jQuery(this).is(":checked")){
            answer = jQuery(this).val()
            jQuery(".active_quiz .warning").remove();
            if(jQuery(this).data('correct')!=1){
                jQuery(".active_quiz .explanation .explanation_inner").show();
                jQuery(this).closest('label').addClass('incorrect-checked');
            }
            else{
                jQuery(this).closest('label').addClass('correct-answer');
            }
        }

        jQuery(".active_quiz input[type='radio']").attr("disabled",true);

        // jQuery(".active_quiz input[type='radio']").each(function () {
        //     if (jQuery(this).data('correct') == 1) {
        //         jQuery(this).closest('label').addClass('correct-answer'); // Add a class like .correct-answer
        //     }
        // });

        var quiz_number = parseInt(jQuery("#quiz_number").val());
        var question_number = parseInt(jQuery("#question_number").val());
        var question_total = parseInt(jQuery(`#question_total`).val())
        
        if(question_number > question_total){
            progress_bar(true);
        }
        jQuery.ajax({

            type: "post",

            url: ajax.ajaxurl,

            data:`action=updateResult&quiz_number=${quiz_number}&question_number=${question_number}&answer=${answer}&id=${jQuery("#id").val()}`,

            dataType: "json",

            success: function (response) {
                

            }

        });

    });

    jQuery("#back").on('click', function(event) {

        event.preventDefault();

        jQuery('.active_quiz').prev().addClass('active_quiz')

        jQuery('.active_quiz').last().hide()

        jQuery('.active_quiz').last().removeClass('active_quiz');

        jQuery('.active_quiz').show();



        $attrID = jQuery('.active_quiz').attr('id').split('-')[1];

        if($attrID==1){ 
            jQuery(`.quiz_main`).addClass("first_step");
            jQuery("#back").hide();
        }

    });
    jQuery(document).on('click',`#reattempt-form input[type="button"]`,function(event){
        event.preventDefault();

        var self = jQuery(this);
        var form = self.closest("form");
        jQuery.ajax({
            type: "post",
            url: ajax.ajaxurl,
            data: `${form.serialize()}&action=reattempt`,
            beforeSend: function(){
                self.find('input[type="submit"]').attr("disabled",true);
            },
            success: function (response) { 
                jQuery("#after_quiz").submit();
            }
        });
    });
    jQuery("#next_quiz").on('submit', function(event) {
        event.preventDefault();

        var data = jQuery(this).serialize();
        var action = jQuery(this).attr('action');

        jQuery.ajax({
            type: "post",
            url: action,
            data: data,
            dataType: "html",
            success: function (response) { 
                jQuery("#after_quiz").submit();
            }
        });
    });
    jQuery("#next").on('click', function(event) {
        event.preventDefault();

        var varition_id = jQuery("#varition_id").val();
        var product_id = jQuery("#product_id").val();
        var question_number = jQuery("#question_number").val();
        var question_total = jQuery("#question_total").val();
        var quiz_number = jQuery("#quiz_number").val();
        var quiz_total = jQuery("#quiz_total").val();
        var quiz_id = jQuery("#quiz_id").val();
        var id = jQuery("#id").val();
        var checked = false;

        if(jQuery('.active_quiz').next().hasClass('quiz')){
            jQuery(`.quiz_main`).removeClass("first_step");
            showNext();
        }
        else{
            if(step=="introduction"){
                var data = `action=getStudyMaterial&varition_id=${varition_id}&product_id=${product_id}&id=${id}`;
            }
            else if(step=="studymaterial"){
                var data = `action=getQuiz&varition_id=${varition_id}&product_id=${product_id}&quiz_number=${quiz_number}&id=${id}`
            }
            else if(step=="quiz"){
                var data = `action=getQuestion&quiz_id=${quiz_id}&question_number=${question_number}&id=${id}&quiz_number=${quiz_number}`;
            }
            else if(step=="question"){

                jQuery(".active_quiz .warning").remove();

                jQuery( ".active_quiz input[type='radio']" ).each(function( i ) {

                    if(jQuery(this).is(":checked")){ checked = true; }

                });
                if(!checked){
                    jQuery(".active_quiz .answers").after(`<p class='warning'>${ajax.language_data.select_answer_click_next}</p>`);
                    return false; 
                }
                if(question_total<question_number && quiz_total == quiz_number){
                    step = "conclusion";
                }
                else if(question_total<question_number){
                    quiz_number++;
                    var data = `action=getQuiz&varition_id=${varition_id}&product_id=${product_id}&quiz_number=${quiz_number}&id=${id}`;
                    jQuery("#quiz_number").val(quiz_number);

                    step ="studymaterial";
                }
                else{
                    var data = "action=getQuestion&quiz_id="+quiz_id+"&question_number="+question_number+"&id="+id+"&quiz_number="+quiz_number
                }
            }

            if(step=='conclusion'){

                $id++;
                jQuery("#back").hide();
                jQuery("#next").hide();

                var conclusion_content = jQuery("#conclusion_content").html();
                var qz_disclaimer = jQuery(`#qz_disclaimer`).html()
                var conclusion = `<div class="quiz active_quiz" style="display:none;" id="quiz-${$id}"><div class="quiz-conclusion">${conclusion_content}${qz_disclaimer}</div></div>`

                jQuery(conclusion).insertAfter(".active_quiz");
                jQuery('.active_quiz').first().hide();
                jQuery('.active_quiz').first().removeClass('active_quiz');
                jQuery(".active_quiz").show();
                jQuery("#conclusion").show();
                jQuery('.holder_name_form').show();
				jQuery(`#certificate-holder-label`).show();
                jQuery(`#next_quiz input[name="certificate_holder"]`).show();
                jQuery(`.disclaimer-check`).show();
                jQuery(`.progress-card`).addClass("progress-card-hidden")
                chageStep(1);

                setTimeout(function(){
                    jQuery(".disclaim-column").fadeIn();
                }, 500);
            }

            else{

                jQuery.ajax({
                    type: "post",
                    url: ajax.ajaxurl,
                    data: data,
                    dataType: "json",
                    success: function (response) {

                        $id++;

                        if(step=="introduction"){

                            var study_materials = ""; 

                            study_materials += jQuery.map(response.data.study_materials, function(material) {

                                var sanitizedTitle = material.material_title.replace(/\\/g, ''); // Remove backslashes

                                return `<div class="disclaim-info">
                                    <p>${sanitizedTitle}</p>
                                    <a href="${material.material_url}" target="_blank">${ajax.language_data.click_here_btn}</a>

                                </div>`;

                            }).join(''); // Join the array elements into a single string without commas

                            var pdfLink = '';
                            if (response.data.study_materials_attach) {
                                pdfLink = `<a href="${response.data.study_materials_attach}" target="_blank" class="view-pdf">${ajax.language_data.view_pdf} <svg width="16" height="20" viewBox="0 0 16 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 7H14.5L9 1.5V7ZM2 0H10L16 6V18C16 18.5304 15.7893 19.0391 15.4142 19.4142C15.0391 19.7893 14.5304 20 14 20H2C1.46957 20 0.960859 19.7893 0.585786 19.4142C0.210714 19.0391 0 18.5304 0 18V2C0 1.46957 0.210714 0.960859 0.585786 0.585786C0.960859 0.210714 1.46957 0 2 0ZM6.93 10.44C7.34 11.34 7.86 12.08 8.46 12.59L8.87 12.91C8 13.07 6.8 13.35 5.53 13.84L5.42 13.88L5.92 12.84C6.37 11.97 6.7 11.18 6.93 10.44ZM13.41 14.25C13.59 14.07 13.68 13.84 13.69 13.59C13.72 13.39 13.67 13.2 13.57 13.04C13.28 12.57 12.53 12.35 11.29 12.35L10 12.42L9.13 11.84C8.5 11.32 7.93 10.41 7.53 9.28L7.57 9.14C7.9 7.81 8.21 6.2 7.55 5.54C7.46927 5.46161 7.37378 5.40003 7.26907 5.35883C7.16435 5.31763 7.0525 5.29764 6.94 5.3H6.7C6.33 5.3 6 5.69 5.91 6.07C5.54 7.4 5.76 8.13 6.13 9.34V9.35C5.88 10.23 5.56 11.25 5.05 12.28L4.09 14.08L3.2 14.57C2 15.32 1.43 16.16 1.32 16.69C1.28 16.88 1.3 17.05 1.37 17.23L1.4 17.28L1.88 17.59L2.32 17.7C3.13 17.7 4.05 16.75 5.29 14.63L5.47 14.56C6.5 14.23 7.78 14 9.5 13.81C10.53 14.32 11.74 14.55 12.5 14.55C12.94 14.55 13.24 14.44 13.41 14.25ZM13 13.54L13.09 13.65C13.08 13.75 13.05 13.76 13 13.78H12.96L12.77 13.8C12.31 13.8 11.6 13.61 10.87 13.29C10.96 13.19 11 13.19 11.1 13.19C12.5 13.19 12.9 13.44 13 13.54ZM3.83 15C3.18 16.19 2.59 16.85 2.14 17C2.19 16.62 2.64 15.96 3.35 15.31L3.83 15ZM6.85 8.09C6.62 7.19 6.61 6.46 6.78 6.04L6.85 5.92L7 5.97C7.17 6.21 7.19 6.53 7.09 7.07L7.06 7.23L6.9 8.05L6.85 8.09Z" fill="#EF5350"/></svg></a>`;
                            }

                            var quiz = `<div class="quiz active_quiz" style="display:none;" id="quiz-${$id}">
                                <div class="disclaim-info-wrapper">
                                    <div class="disclaim-info-head">
                                        <h3>${ajax.language_data.download_material_heading}</h3>
                                        ${pdfLink}
                                    </div>
                                    <div class="disclaim-info-body">
                                    ${study_materials}
                                    </div>
                                </div>
                            </div>`


                            jQuery(quiz).insertAfter(".active_quiz");

                            jQuery("#back").show()

                            step = 'studymaterial';

                        }

                        else if(step=="studymaterial"){
                            var quiz_number = jQuery(`#quiz_number`).val();
                            var quiz = `<div class="quiz active_quiz" style="display:none;" id="quiz-${$id}">
                                <div class="quiz-intro">
                                <h3>${ajax.language_data.module} ${quiz_number}: ${response.data.name.replace(/\\/g, '')}</h3>${response.data.description.replace(/\\/g, '')}
                                </div>
                            </div>`;



                            jQuery(quiz).insertAfter(".active_quiz");

                            jQuery("#back").show()

                            step = 'quiz';

                            jQuery("#question_total").val(response.question_total)

                            jQuery("#quiz_id").val(response.data.id);

                            jQuery("#question_number").val(1);

                            progress_bar();

                        }

                        else if(step=="quiz" || step=="question"){

                            var answers = ""; 

                            jQuery.each(response.data.answers, function( key, value) {

                                var answer = value.answer

                                answer = answer.replace("\'", "'");

                                answer = answer.replace('\"', '"');

                                answers += `<label>

                                    <div class="custom-chekbox radio">

                                        <input type="radio" name="answers${response.data.id}" class="answer" value="${key}" data-correct="${value.isCorrect}" ><span></span>

                                    </div>

                                    <span>${answersIndex[key]}. ${answer.replace(/\\/g, '')}</span>

                                </label>`;

                                if(value.isCorrect==1){ correctAnswer = `${answersIndex[key]}. ${answer}`;}

                            })

                            explanation = response.data.explanation;
                            explanation_content = `<h5><span>${ajax.language_data.correct_answer}: </span>${correctAnswer.replace(/\\/g, '')}</h5>`;

                            if(explanation!=""){
                                explanation_content += `<h5><span>${ajax.language_data.response_correct_answer}: </span>${explanation.replace(/\\/g, '')}</h5>`;
                            }

                            var question_number = jQuery(`#question_number`).val();
                            var quiz_number = jQuery(`#quiz_number`).val();
                            var question = `<div class="quiz active_quiz" style="display:none;" id="quiz-`+$id+`">
                                <h3 class="qz-title">${ajax.language_data.module} ${quiz_number}: ${response.data.quiz.replace(/\\/g, '')}</h3>
                                <div class="quiz_question_answer">
                                    <div id="question"><p>${ajax.language_data.question_prefix}${question_number}. `+response.data.question.replace(/\\/g, '')+`</p></div>
                                    <ol class="answers" >`+answers+`</ol>
                                </div>
                                <div class="explanation" ><div class="explanation_inner" style="display:none">`+explanation_content+`</div></div>

                            </div>`;

                            jQuery(question).insertAfter(".active_quiz");

                            var question_number = jQuery("#question_number").val()
                            question_number++;
                            jQuery("#question_number").val(question_number)
                            step = 'question';

                            progress_bar();
                        }
                        jQuery(`.quiz_main`).removeClass("first_step");
                        jQuery('.active_quiz').first().hide();
                        jQuery('.active_quiz').first().removeClass('active_quiz');;
                        jQuery(".active_quiz").show();
                        jQuery("#step").val(step)
                    },
                    complete: function () {

                    },
                });
            }
        }
    });
});
function progress_bar(is_completed = false){
    var quiz_number = parseInt(jQuery(`#quiz_number`).val())
    var quiz_total = parseInt(jQuery(`#quiz_total`).val())
    var progress_text_2 = ajax.language_data.progress_text_2;
    var completed_quiz = is_completed ? quiz_number : quiz_number - 1;
    
    var progress = Math.round((completed_quiz/quiz_total)*100);
    jQuery(`.progress-circle`).css("--value",progress);
    jQuery(`.progress-circle span`).html(`${progress}%`);
    jQuery(`.progress-card`).removeClass("progress-card-hidden");
    const replacements = {
        "%complted%": completed_quiz,
        "%total%": quiz_total
    };
    for (const [search, replace] of Object.entries(replacements)) {
        progress_text_2 = progress_text_2.replaceAll(search, replace);
    }
    jQuery(`.progress-card .progress-text p`).html(progress_text_2);
}
function showNext(){
    jQuery("#back").show();
    jQuery('.active_quiz').next().addClass('active_quiz')
    jQuery('.active_quiz').first().hide();
    jQuery('.active_quiz').first().removeClass('active_quiz');
    jQuery(".active_quiz").show();
}
function chageStep(step){
    jQuery.ajax({
        type: "post",
        url: ajax.ajaxurl,
        data : `action=chageStep&step=${step}&id=${jQuery("#id").val()}`,
        dataType: "json",
        success: function (response) {

        },
        complete: function () {

        },
    });
}
const checkbox = document.getElementById('disclaimer-check');
const submitButton = document.getElementById('conclusion');

if(checkbox){

   // Enable or disable submit button based on checkbox state
    checkbox.addEventListener('change', function() {
        if (checkbox.checked) {
            submitButton.disabled = false; // Enable the submit button
        } else {
            submitButton.disabled = true; // Disable the submit button
        }
    }); 
}

window.onload = function() {
    window.onbeforeunload = null;
};