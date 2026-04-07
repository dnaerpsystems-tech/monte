<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/

function send_footer_scripts()
{
    global $js_footer_userlib;
    $js = '';
    foreach ($js_footer_userlib as $jsfile) {
        $js .= '<script language="javascript" type="text/javascript" src="' .
            $jsfile . '"></script>';
    }

    echo $js;
}

function check_module_name($name)
{
    global $installed_extensions;
    $installed = false;
    if (isset($installed_extensions) && !empty($installed_extensions)) {
        foreach ($installed_extensions as $ext) {
            $hook_class = 'hooks_' . $ext['package'];
            if ($ext['active'] && class_exists($hook_class) && $name == $ext['package']) {
                $installed = true;
                break;
            }
        }
    }
    return $installed;
}


function page_footer($no_menu = false, $is_index = false)
{
    global $path_to_root, $js_lib, $Validate, $Editors, $Ajax, $sql_queries;


    $page_header_args = func_get_args();
    hook_invoke_all('pre_footer', $page_header_args);

    include_once($path_to_root . "/themes/" . user_theme() . "/renderer.php");
    $rend = new renderer();
    $rend->menu_footer($no_menu, $is_index);

    echo "<script type='text/javascript'>
		let themePath = '" . $path_to_root . '/themes/' . user_theme() . '/' . "';
		let appPath = '" . $path_to_root . "';
	</script>";

    echo "<!-- BEGIN: Vendor JS-->\n";
    echo "<script src='$path_to_root/themes/default/assets/vendors/js/vendors.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/fonts/LivIconsEvo/js/LivIconsEvo.tools.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/fonts/LivIconsEvo/js/LivIconsEvo.defaults.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/fonts/LivIconsEvo/js/LivIconsEvo.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/vendors/js/select2/select2.min.js'></script>\n";
    echo "<!-- BEGIN Vendor JS-->\n";
    echo "\n";

    echo "<!-- BEGIN: Theme JS-->\n";
    echo "<script src='$path_to_root/themes/default/assets/js/vertical-menu-light.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/js/app-menu.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/js/app.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/js/components.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/js/footer.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/js/customizer.min.js'></script>\n";
    echo "<script src='$path_to_root/themes/default/assets/js/select-form.min.js'></script>\n";
    if ($is_index)
        echo "    <script src='$path_to_root/themes/default/assets/vendors/js/apex-charts.js'></script>\n";
    echo "<!-- END: Theme JS-->\n";
    echo "\n";

    echo "\n";

    $pfound = check_module_name('Projects') || check_module_name('FrontHrm') || check_module_name('po_approval');
    if ($pfound) {
        echo "<script type='text/javascript'>
	
			$(document).ready(function() {
				var firebaseConfig = {
                    apiKey: 'AIzaSyDtffbEiT33AeqET6yhA4tVSuLgCzPWu3Q',
                    authDomain: 'fa-push-notifications.firebaseapp.com',
                    databaseURL: 'https://fa-push-notifications.firebaseio.com',
                    projectId: 'fa-push-notifications',
                    storageBucket: 'fa-push-notifications.appspot.com',
                    messagingSenderId: '819938641971',
                    appId: '1:819938641971:web:68f8f577540ebb35a7bb46',
                    measurementId: 'G-WZ3LHYQ9VZ'
                  };
                firebase.initializeApp(firebaseConfig);

                // Retrieve Firebase Messaging object.
                const messaging = firebase.messaging();
                navigator.serviceWorker.register('$path_to_root/themes/default/firebase-messaging-sw.js')
                    .then((registration) => {
                        messaging.useServiceWorker(registration);
                        messaging.requestPermission()
                            .then(function() {
                                
                              console.log('Notification permission granted.');
                             
                              // TODO(developer): Retrieve an Instance ID token for use with FCM.
                              if(isTokenSentToServer()) {
                                console.log('Token already saved.');
                              } else {
                                getRegToken();
                              }
                        
                            })
                            .catch(function(err) {
                              console.log('Unable to get permission to notify.', err);
                            });
                    });
                
                function getRegToken(argument) {
                    messaging.getToken()
                      .then(function(currentToken) {
                        if (currentToken) {
                          saveToken(currentToken);
                          // console.log(currentToken);
                          setTokenSentToServer(true);
                        } else {
                          console.log('No Instance ID token available. Request permission to generate one.');
                          setTokenSentToServer(false);
                        }
                      })
                      .catch(function(err) {
                        console.log('An error occurred while retrieving token. ', err);
                        setTokenSentToServer(false);
                      });
                }
                
                function setTokenSentToServer(sent) {
                    window.localStorage.setItem('sentToServer', sent ? 1 : 0);
                }
            
                function isTokenSentToServer() {
                    return window.localStorage.getItem('sentToServer') == 1;
                }
            
                function saveToken(currentToken) {
                    $.ajax({
                        url: '$path_to_root/modules/Projects/action.php',
                        method: 'post',
                        data: 'token=' + currentToken
                    }).done(function(result){
                        console.log(result);
                    })
                }
            
                messaging.onMessage(function(payload) {
                  var notificationTitle = payload.notification.title;
                  var notificationOptions = {
                    body: payload.notification.body,
                    icon: payload.notification.icon
                  };
                  var notification = new Notification(notificationTitle,notificationOptions);
                  notification.onclick = function(event) {
                   event.preventDefault(); // prevent the browser from focusing the Notification's tab
                    window.open(payload.data.url);
                    }
                });
            });
		</script>";
    }

    $select_js = "
!function (t) {
    \"use strict\";

    function e(e) {
        e.element;
        return e.id ? \"<i class='\" + t(e.element).data(\"icon\") + \"'></i>\" + e.text : e.text
    }

   t(\".select2-size-sm:not([multiple])\").select2({dropdownAutoWidth: true, containerCssClass: \"select-sm\"})
        .on('select2:close', function() { $(this).focus(); })
        .on('select2:open', function(e){
            if($('.select2-dropdown > div').length > 0)
                $('.select2-dropdown').find('div').remove();

            var onclick_val = $(e.target).parent().siblings('img').attr('onclick');
            if(typeof onclick_val != 'undefined') {
                $('.select2-dropdown').append('<div><span class=\"quikmenu\"><i class=\"ficon bx bx-search-alt\" ></i>Advanced Search</span></div>');
                $('.select2-dropdown > div').attr('onclick', onclick_val).click(function(){
                    $('select').select2('close');
                });
            }
            $.each(editors, function(key, val) {
                if($(e.target).attr('id') == val[1]) {
                    $('.select2-dropdown').append('<div key='+key+'><span class=\"quikmenu\"><i class=\"ficon bx bx-plus\" ></i>Add New (F' + (key-111) + ')</span></div>');
                    $('.select2-dropdown > div').attr('key', key).click(function(){
                        var e2 = jQuery.Event('keydown');
                        e2.keyCode = key;
                        $('.select2-dropdown').trigger(e2);
                        $('select').select2('close');
                    });
                }
            });
        });
        t(\".multi\").select2({dropdownAutoWidth: true, containerCssClass: \"select-sm\"})
        .on('select2:close', function() { $(this).focus(); });
        var mlayout = localStorage.getItem('layout');
            if (!mlayout)
                localStorage.setItem('layout', 'light-layout');
        var mlayout = localStorage.getItem('layout');
     
        if (mlayout) {
            if (mlayout === 'dark-layout') {
                    $('.label').addClass('label-dark');
                    $('.tableheader').addClass('tableheader-dark');
                    $('.tableheader2').addClass('tableheader2-dark');
                    $('.evenrow').addClass('evenrow-dark'); 
                    $('.overduebg').addClass('overduebg-dark'); 
                    $('.stockmankobg').addClass('stockmankobg-dark'); 
                    $('.horizontal-menu-list').addClass('horizontal-menu-list-dark'); 
                    $('.select-sm').addClass('select-sm-dark'); 
                    $('#CC').addClass('date-picker-dark');
            }else{
                 $('.label').removeClass('label-dark');
                 $('.tableheader').removeClass('tableheader-dark');
                 $('.tableheader2').removeClass('tableheader2-dark');
                 $('.evenrow').removeClass('evenrow-dark');
                 $('.overduebg').removeClass('overduebg-dark');
                 $('.stockmankobg').removeClass('stockmankobg-dark');
                 $('.horizontal-menu-list').removeClass('horizontal-menu-list-dark');
                 $('.select-sm').removeClass('select-sm-dark');
                 $('#CC').removeClass('date-picker-dark');
            }
        }
        
}((window, document, jQuery));


    ";

    if (in_ajax()) {
        $Ajax->addScript(true, $select_js);
    } else {
        add_js_source($select_js);
    }

    $edits = "editors = " . $Ajax->php2js($Editors) . ";";
    $Ajax->addScript('editors', $edits);

    echo "<script type='text/javascript'>
		_focus = '" . get_post('_focus') . "';
		_validate = " . $Ajax->php2js($Validate) . ";
		var $edits
	</script>";

    add_user_js_data();

    send_footer_scripts();

    echo "\n<script type=\"text/javascript\"><!--\n";

    foreach ($js_lib as $text)
        echo $text;
    echo "\n--></script>\n";

    if ($sql_queries) {
        div_start('footer_debug');
        echo "<div class='note_msg'>$sql_queries</div>";
        div_end();
    }
    echo "</body></html>\n";
}

