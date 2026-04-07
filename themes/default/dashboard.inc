<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/

function dashboard($sel_app)
{

    global $style;
    if (is_object($sel_app) && !$_SESSION["wa_current_user"]->check_application_access($sel_app))
        return;
    echo $style;

    //check_for_overdue_recurrent_invoices();
    if ($sel_app == "orders")
        sales_dashboard();
    elseif ($sel_app == "AP")
        purchase_dashboard();
    elseif ($sel_app == "stock")
        inventory_dashboard();
    elseif ($sel_app == "manuf")
        manufacture_dashboard();
    elseif ($sel_app == "assets")
        fixed_assets_dashboard();
    elseif ($sel_app == "proj")
        dimensions_dashboard();
    elseif ($sel_app == "GL")
        gl_dashboard();
    elseif ($sel_app == "FrontHrm")
        hr_dashboard();
    elseif ($sel_app == "Projects")
        project_dashboard();
    elseif ($sel_app == "desktop")
        desktop_dashboard();
    elseif ($sel_app == "mpos_r")
        pos_dashboard();
    else
        system_dashboard();
}

function desktop_dashboard()
{
    global $path_to_root, $Ajax;

    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });
        
    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";

     
        
    function drawPOSSalesSummaryChartMonthly(mdata,mode){
            var POSSummaryChartOptions = {
            chart: {
              height: 270,
              type: 'line',
              stacked: false,
              toolbar: {
                show: false,
              },
              sparkline: {
                enabled: true
              },
            },
             colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
             fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: 'vertical',
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
             series: [{
              name: mode?'" . _("This Year") . "':'" . _("This Month") . "',
              data: mdata.month.current.series,
              type: 'area',
            }, {
              name: mode?'" . _("Last Year") . "':'" . _("Last Month") . "',
              data: mdata.month.last.series,
              type: 'line',
            }],
        
            xaxis: {
              offsetY: -50,
              categories: mdata.month.current.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            tooltip: {
              x: { show: false }
            },
          }
        
          var POSSalesSummary = new ApexCharts(
            document.querySelector(\"#top_sales_summary\"),
           POSSummaryChartOptions
          );
        
          POSSalesSummary.render();
    }
    
     function getDesktopPOSData(summary) {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'desktop', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
             
                 let resp = $.parseJSON(data);
                
                $('#last-day-sales').text(resp.last_day_sales);
                $('#last-week-sales').text(resp.last_week_sales);
                $('#last-week-cash-sales').text(resp.last_week_cash_sales);
                $('#last-week-card-sales').text(resp.last_week_card_sales);
              
                $('#table-top-pos-sold-items-tbody').empty();

          if (summary === 'daily') {
              $.each(resp.top_pos_daily_sold_items, function(key, value) {
              $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>' + value.description + '</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>' + value.total + '</td><td class=\'py-1 line-ellipsis text-right \'>' + value.costs + '</td><td class=\'text-right text-warning py-1 line-ellipsis \'>' + value.qty + '</td></tr>');
           });
             } else if (summary === 'weekly') {
                   $.each(resp.top_pos_weekly_sold_items, function(key,value) {
                
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                });
              } else if (summary === 'monthly') {
                   $.each(resp.top_pos_monthly_sold_items, function(key,value) {
                
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                });
               } else {
                  $.each(resp.top_pos_yearly_sold_items, function(key,value) {
                
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                });
            }


                $.each(resp.pos_sales, function(key,value) {
               
                   $('#table-pos-sales-tbody').append('<tr><td class=\'py-1 \'>'+value.pos_name+'</td><td class=\' text-primary py-1 line-ellipsis \'>'+value.user_id+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.total+'</td></tr>');

                }); 
                 drawPOSSalesSummaryChartMonthly(resp.pos_area_chart);

                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }
     function getDesktopSalesPOSData(summary) {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'desktop', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
             
                 let resp = $.parseJSON(data);
                $('#last-day-sales').text(resp.last_day_sales);
                $('#last-week-sales').text(resp.last_week_sales);
                $('#last-week-cash-sales').text(resp.last_week_cash_sales);
                $('#last-week-card-sales').text(resp.last_week_card_sales);
                $('#table-top-pos-sold-items-tbody').empty();

          if (summary === 'daily') {
              $.each(resp.top_pos_daily_sold_items, function(key, value) {
              $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>' + value.description + '</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>' + value.total + '</td><td class=\'py-1 line-ellipsis text-right \'>' + value.costs + '</td><td class=\'text-right text-warning py-1 line-ellipsis \'>' + value.qty + '</td></tr>');
           });
             } else if (summary === 'weekly') {
                   $.each(resp.top_pos_weekly_sold_items, function(key,value) {
                
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                });
              } else if (summary === 'monthly') {
                   $.each(resp.top_pos_monthly_sold_items, function(key,value) {
                
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                });
               } else {
                  $.each(resp.top_pos_yearly_sold_items, function(key,value) {
                
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                });
            }


               

                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }
   $(document).ready(function() {
       getDesktopPOSData('yearly');
             $( '#top_pos_daily_sold_items' ).click(function() {
          $('#top_pos_sold_items').empty();
          getDesktopSalesPOSData('daily');
          $('#top_pos_daily_sold_items').addClass('btn-primary glow' );
           $('#top_pos_weekly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_weekly_sold_items').addClass('btn-light-primary' );
           $('#top_pos_monthly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_monthly_sold_items').addClass('btn-light-primary' );
            $('#top_pos_yearly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_yearly_sold_items').addClass('btn-light-primary' );
            });
            
         $( '#top_pos_weekly_sold_items' ).click(function() {
          $('#top_pos_sold_items').empty();
          getDesktopSalesPOSData('weekly');
          
          $('#top_pos_weekly_sold_items').addClass('btn-primary glow' );
           $('#top_pos_daily_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_daily_sold_items').addClass('btn-light-primary' );
           $('#top_pos_monthly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_monthly_sold_items').addClass('btn-light-primary' );
            $('#top_pos_yearly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_yearly_sold_items').addClass('btn-light-primary' );
          
                });
        $( '#top_pos_monthly_sold_items' ).click(function() {
          $('#top_pos_sold_items').empty();
          getDesktopSalesPOSData('monthly');
           $('#top_pos_monthly_sold_items').addClass('btn-primary glow' );
           $('#top_pos_daily_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_daily_sold_items').addClass('btn-light-primary' );
           $('#top_pos_weekly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_weekly_sold_items').addClass('btn-light-primary' );
            $('#top_pos_yearly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_yearly_sold_items').addClass('btn-light-primary' );
         
        });
         $( '#top_pos_yearly_sold_items' ).click(function() {
          $('#top_pos_sold_items').empty();
          getDesktopSalesPOSData('yearly');
           $('#top_pos_yearly_sold_items').addClass('btn-primary glow' );
           $('#top_pos_daily_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_daily_sold_items').addClass('btn-light-primary' );
           $('#top_pos_weekly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_weekly_sold_items').addClass('btn-light-primary' );
            $('#top_pos_monthly_sold_items').removeClass('btn-primary glow' );
          $('#top_pos_monthly_sold_items').addClass('btn-light-primary' );
        });
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }
//  $.each(resp.top_customers, function(key,value) {
//                $('#table-top-sold-items').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
//
//                 $('#table-pos-sales').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
//                 });


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch' style=\"display:grid;\">\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-label font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Day Sales") . "</div>\n";
    echo "                                                <h5 id='last-day-sales' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-cart font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Week Sales") . "</div>\n";
    echo "                                                <h5 id='last-week-sales'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-purchase-tag font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Week Cash Sales") . "</div>\n";
    echo "                                                <h5 id='last-week-cash-sales' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-box font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Week Card Sales") . "</div>\n";
    echo "                                                <h5 id='last-week-card-sales' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";

    echo "                        <div class='card'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Monthly Sales Summary") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='top_sales_summary'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                        </div>\n";


    echo "                    </div>\n";


    echo "</div>\n";


    echo "<div class='row'>\n";
    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";


    echo "                        <div class='card' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Top Sold Items") . "</h4>\n";
    echo "                                            <div class='d-flex'>\n";
    echo "                                                <button type='button' id='top_pos_daily_sold_items' class='btn btn-sm btn-light-primary mr-1'>Daily</button>\n";
    echo "                                                <button type='button' id='top_pos_weekly_sold_items' class='btn btn-sm btn-light-primary mr-1'>Weekly</button>\n";
    echo "                                                <button type='button' id='top_pos_monthly_sold_items' class='btn btn-sm btn-light-primary mr-1'>Monthly</button>\n";
    echo "                                                <button type='button' id='top_pos_yearly_sold_items' class='btn btn-sm btn-primary glow'>Yearly</button>\n";
    echo "                                            </div>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-top-sold-pos-items' class='table table-borderless table-striped table-overdue-recurrent-invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th >" . _("Item") . "</th>\n";
    echo "                <th class='text-right '>" . _("Sales") . "</th>\n";
    echo "                <th class='text-right '>" . _("Costs") . "</th>\n";
    echo "                <th class='text-right '>" . _("Quantity") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-top-pos-sold-items-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "                            </div>\n";


    echo "    </div>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";

    echo "                        <div class='card' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Salesman Wise Last Week Sales") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";

    echo "        <table id='table-top-sold-items' class='table table-borderless table-striped table-overdue-recurrent-invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th>" . _("POS") . "</th>\n";
    echo "                <th>" . _("SalesMan") . "</th>\n";
    echo "                <th class='text-right '>" . _("Sales value") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-pos-sales-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "                            </div>\n";


    echo "    </div>\n";


    echo "</section>\n";


}


function pos_dashboard()
{
    global $path_to_root, $Ajax;

    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });
        
    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";

     
        
    function drawPOSSalesSummaryChartMonthly(mdata,mode){
            var POSSummaryChartOptions = {
            chart: {
              height: 270,
              type: 'line',
              stacked: false,
              toolbar: {
                show: false,
              },
              sparkline: {
                enabled: true
              },
            },
             colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
             fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: 'vertical',
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
             series: [{
              name: mode?'" . _("This Year") . "':'" . _("This Month") . "',
              data: mdata.month.current.series,
              type: 'area',
            }, {
              name: mode?'" . _("Last Year") . "':'" . _("Last Month") . "',
              data: mdata.month.last.series,
              type: 'line',
            }],
        
            xaxis: {
              offsetY: -50,
              categories: mdata.month.current.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            tooltip: {
              x: { show: false }
            },
          }
        
          var POSSalesSummary = new ApexCharts(
            document.querySelector(\"#top_sales_summary\"),
           POSSummaryChartOptions
          );
        
          POSSalesSummary.render();
    }
    
     function getDesktopPOSData(summary) {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'mpos_r', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
             
                 let resp = $.parseJSON(data);
                
                $('#last-day-sales').text(resp.last_day_sales);
                $('#last-week-sales').text(resp.last_week_sales);
                $('#last-week-cash-sales').text(resp.last_week_cash_sales);
                $('#last-week-card-sales').text(resp.last_week_card_sales);
              
                $('#table-top-pos-sold-items-tbody').empty();
                $.each(resp.top_pos_sold_items, function(key,value) {
                  $('#table-top-pos-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                }); 
                $('#table-pos-sales-tbody').empty();
                $.each(resp.pos_sales, function(key,value) {
               
                   $('#table-pos-sales-tbody').append('<tr><td class=\'py-1 \'>'+value.pos_name+'</td><td class=\' text-primary py-1 line-ellipsis \'>'+value.user_id+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.total+'</td></tr>');

                }); 
                 drawPOSSalesSummaryChartMonthly(resp.pos_area_chart);

                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
       getDesktopPOSData();
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }
//  $.each(resp.top_customers, function(key,value) {
//                $('#table-top-sold-items').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
//
//                 $('#table-pos-sales').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
//                 });


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch' style=\"display:grid;\">\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-label font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Day Sales") . "</div>\n";
    echo "                                                <h5 id='last-day-sales' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-cart font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Week Sales") . "</div>\n";
    echo "                                                <h5 id='last-week-sales'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-purchase-tag font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Week Cash Sales") . "</div>\n";
    echo "                                                <h5 id='last-week-cash-sales' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-box font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Last Week Card Sales") . "</div>\n";
    echo "                                                <h5 id='last-week-card-sales' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";

    echo "                        <div class='card'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Monthly Sales Summary") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='top_sales_summary'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                        </div>\n";


    echo "                    </div>\n";


    echo "</div>\n";


    echo "<div class='row'>\n";
    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";


    echo "                        <div class='card' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Top Sold Items") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-top-sold-pos-items' class='table table-borderless table-striped table-overdue-recurrent-invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th >" . _("Item") . "</th>\n";
    echo "                <th class='text-right '>" . _("Sales") . "</th>\n";
    echo "                <th class='text-right '>" . _("Costs") . "</th>\n";
    echo "                <th class='text-right '>" . _("Quantity") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-top-pos-sold-items-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "                            </div>\n";


    echo "    </div>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";

    echo "                        <div class='card' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Salesman Wise Last Week Sales") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";

    echo "        <table id='table-top-sold-items' class='table table-borderless table-striped table-overdue-recurrent-invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th>" . _("POS") . "</th>\n";
    echo "                <th>" . _("SalesMan") . "</th>\n";
    echo "                <th class='text-right '>" . _("Sales value") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-pos-sales-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "                            </div>\n";


    echo "    </div>\n";


    echo "</section>\n";


}


function sales_dashboard()
{
    global $path_to_root, $Ajax;


    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";
    
    function drawRegionalChart(data){
    var options = {
          series: data.series,
          chart: {
          height: 260,
          type: 'radialBar',
        },
        plotOptions: {
          radialBar: {
            dataLabels: {
              name: {
                fontSize: '17px',
              },
              value: {
                fontSize: '11px',
              },
              total: {
                show: true,
                label: '" . _("Total") . "',
                formatter: function (w) {
                  // By default this function returns the average of all series. The below is just an example to show the use of custom formatter function
                  return data.sum;
                }
              }
            }
          }
        },
        labels: data.labels,
        };
        $('#regionalSales').empty();
        var regionalSales = new ApexCharts(document.querySelector(\"#regionalSales\"), options);
        regionalSales.render();
    }
    
    function drawSalesSummaryChartMonthly(mdata,mode){
            var orderSummaryChartOptions = {
            chart: {
              height: 270,
              type: 'line',
              stacked: false,
              toolbar: {
                show: false,
              },
              sparkline: {
                enabled: true
              },
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: \"vertical\",
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
            series: [{
              name: mode?'" . _("This Year") . "':'" . _("This Month") . "',
              data: mdata.current.series,
              type: 'area',
            }, {
              name: mode?'" . _("Last Year") . "':'" . _("Last Month") . "',
              data: mdata.last.series,
              type: 'line',
            }],
        
            xaxis: {
              offsetY: -50,
              categories: mdata.current.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            tooltip: {
              x: { show: false }
            },
          }
        
          var salesSummaryChartMonthly = new ApexCharts(
            document.querySelector(\"#sales-summary-chart\"),
            orderSummaryChartOptions
          );
        
          salesSummaryChartMonthly.render();
    }
    

    function getSalesData(summary) {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'sales', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#customerCount').text(resp.customer_count);
                $('#branchCount').text(resp.branch_count);
                $('#salesMenCount').text(resp.salesman_count);
                $('#areaCount').text(resp.areas_count);
                $('#totalSalesValue').text(resp.total_sales.current);
                $('#salesBar').width(resp.total_sales.percent+'%');
                $('#topCustomerList').empty();
                $.each(resp.top_customers, function(key,value) {
                  $('#topCustomerList').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.name+'</p><small class=\'text-info\'>'+value.debtor_ref+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem; min-width:100px;\'>'+value.total+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
                $('#table-overdue-recurrent-invoices-tbody').empty();
                $.each(resp.overdue_recurrent_invoices, function(key,value) {
                  $('#table-overdue-recurrent-invoices-tbody').append('<tr><td class=\'py-1 line-ellipsis \'>'+value.description+'</td><td class=\'text-center  text-primary py-1 line-ellipsis \'><a href=\'$path_to_root/sales/view/view_sales_order.php?trans_no='+value.order_no+'&trans_type=30\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.order_no+'</a></td><td class=\'py-1 line-ellipsis \'>'+value.customer+'</td><td class=\'text-center text-warning py-1 line-ellipsis \'>'+value.next_inv+'</td></tr>');
                }); 
                
                $('#table-overdue-invoices-tbody').empty();
                $.each(resp.overdue_sales_invoices, function(key,value) {
                  $('#table-overdue-invoices-tbody').append('<tr><td class=\'text-center py-1 line-ellipsis \'><a href=\'$path_to_root/sales/view/view_invoice.php?trans_no='+value.trans_no+'&trans_type=10\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.trans_no+'</a></td><td class=\'text-center py-1 line-ellipsis \'>'+value.reference+'</td><td class=\'text-center py-1 line-ellipsis \'>'+value.tran_date+'</td><td class=\'text-center text-warning py-1 line-ellipsis \'>'+value.due_date+'</td><td class=\'py-1 line-ellipsis \'>'+value.customer_name+'</td><td class=\'py-1 line-ellipsis \'>'+value.br_name+'</td><td class=\'text-center py-1 line-ellipsis \'>'+value.curr_code+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.total+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.remainder+'</td><td class=\'text-center  text-warning py-1 line-ellipsis \'>'+value.days+'</td></tr>');
                }); 
                
                if(summary=='weekly')
                    drawSalesSummaryChartMonthly(resp.sales_summary_chart_data.day,false);
                else
                    drawSalesSummaryChartMonthly(resp.sales_summary_chart_data.month,true);  
                    
                drawRegionalChart(resp.sales_by_region);
          
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
       getSalesData('month');
       $( '#weekly-sales-summary' ).click(function() {
          $('#sales-summary-chart').empty();
          getSalesData('weekly');
          $('#weekly-sales-summary').addClass('btn-primary glow' );
          $('#monthly-sales-summary').removeClass('btn-primary glow' );
          $('#monthly-sales-summary').addClass('btn-light-primary' );
        });
        $( '#monthly-sales-summary' ).click(function() {
          $('#sales-summary-chart').empty();
          getSalesData('month');
          $('#monthly-sales-summary').addClass('btn-primary glow' );
          $('#weekly-sales-summary').removeClass('btn-primary glow' );
          $('#weekly-sales-summary').addClass('btn-light-primary' );
        });
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-group font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Customers") . "</div>\n";
    echo "                                                <h5 id='customerCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-detail font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Branches") . "</div>\n";
    echo "                                                <h5 id='branchCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-voice font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Sales People") . "</div>\n";
    echo "                                                <h5 id='salesMenCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-globe font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Sales Areas") . "</div>\n";
    echo "                                                <h5 id='areaCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";
    echo "                        <div class='card'>\n";
    echo "                            <div class='row'>\n";
    echo "                                <!-- Order Summary Starts -->\n";
    echo "                                <div class='col-md-8 col-12 order-summary border-right pr-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Sales Summary") . "</h4>\n";
    echo "                                            <div class='d-flex'>\n";
    echo "                                                <button type='button' id='weekly-sales-summary' class='btn btn-sm btn-light-primary mr-1'>" . _("Weekly") . "</button>\n";
    echo "                                                <button type='button' id='monthly-sales-summary' class='btn btn-sm btn-primary glow'>" . _("Monthly") . "</button>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='sales-summary-chart'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                                <!-- Sales History Starts -->\n";
    echo "                                <div class='col-md-4 col-12 pl-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Customers") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topCustomerList' class='card-body pb-1 ' style='max-height: 200px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                        <div class='card-footer border-top pb-md-0'>\n";
    echo "                                            <h5>" . _("Total Sales") . "</h5>\n";
    echo "                                            <span id='totalSalesValue' class='text-primary text-bold-500'>&nbsp;</span>\n";
    echo "                                            <div class='progress progress-bar-primary progress-sm mt-50 mb-md-50'>\n";
    echo "                                                <div id='salesBar' class='progress-bar' role='progressbar' aria-valuenow='78'  ></div>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "                        </div>\n";
    echo "                    </div>\n";


    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-8 col-12 align-self-stretch'>\n";


    echo "<div class='card  ' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Overdue Recurrent Invoices") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue-recurrent-invoices' class='table table-borderless table-striped table-overdue-recurrent-invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th >" . _("Description") . "</th>\n";
    echo "                <th class='text-center '>" . _("Template No") . "</th>\n";
    echo "                <th>" . _("CUSTOMER/BRANCH") . "</th>\n";
    echo "                <th class='text-center '>" . _("NEXT INVOICE") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-overdue-recurrent-invoices-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";


    echo "    </div>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'>\n";


    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Sales by Region") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='regionalSales' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";


    echo "    </div>\n";

    echo "    </div>\n";

    echo "</div>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-12 align-self-stretch'>\n";

    echo "<div class='card  ' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Overdue Invoices") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th class='text-center '>#</th>\n";
    echo "                <th class='text-center '>" . _("Ref.") . "</th>\n";
    echo "                <th class='text-center '>" . _("Date") . "</th>\n";
    echo "                <th class='text-center '>" . _("Due Date") . "</th>\n";
    echo "                <th>" . _("Customer") . "</th>\n";
    echo "                <th>" . _("Branch") . "</th>\n";
    echo "                <th class='text-center '>" . _("Currency") . "</th>\n";
    echo "                <th class='text-right '>" . _("Total") . "</th>\n";
    echo "                <th class='text-right '>" . _("PENDING") . "</th>\n";
    echo "                <th class='text-center '>" . _("DAYS") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-overdue-invoices-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";

    echo "    </div>\n";

    echo "</div>\n";

    echo "</section>\n";


}

function purchase_dashboard()
{
    global $path_to_root, $Ajax;
    $currency = get_company_currency();
    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });
        
        var primary = '#5A8DEE';
        var danger = '#FF5B5C';
        var warning = '#FDAC41';
        var info = '#00CFDD';
        var secondary = '#828D99';
        var secondary_light = '#e7edf3';
        var light_primary = '#E2ECFF';
    
         function drawPurchaseSummaryChartMonthly(mdata,mode){
            var purchaseSummaryChartOptions = {
            chart: {
              height: 270,
              type: 'line',
              stacked: false,
              toolbar: {
                show: false,
              },
              sparkline: {
                enabled: true
              },
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: 'vertical',
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
            series: [{
              name: mode?'" . _("This Year") . "':'" . _("This Month") . "',
              data: mdata.current.series,
              type: 'area',
            }, {
              name: mode?'" . _("Last Year") . "':'" . _("Last Month") . "',
              data: mdata.last.series,
              type: 'line',
            }],
        
            xaxis: {
              offsetY: -50,
              categories: mdata.current.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            tooltip: {
              x: { show: false }
            },
          }
        
          var purchaseSummaryChartMonthly = new ApexCharts(
            document.querySelector('#purchase-summary-chart'),
            purchaseSummaryChartOptions
          );
        
          purchaseSummaryChartMonthly . render();
    }
    
    function getPurchaseData(summary) {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'purchase', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#supplierCount').text(resp.supplier_count);
                $('#purchasableitemsCount').text(resp.purchasable_items_count);
                $('#totalPurchase').text('$currency '+resp.total_purchase);
                $('#progress_bar').width(resp.purchase_percentage+'%');
                $('#topSuppliersList').empty();
                    $.each(resp.top_suppliers, function(key,value) {
                    $('#topSuppliersList').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.suppliername+'</p><small class=\'text-info\'>'+value.supp_ref+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem; min-width:100px;\'>'+value.total+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
                
                $('#table-overdue-purchase-invoices-tbody').empty();
                $.each(resp.overdue_purchase_invoices, function(key,value) {
                  $('#table-overdue-purchase-invoices-tbody').append('<tr><td class=\'text-center py-1 line-ellipsis \'><a href=\'$path_to_root/purchasing/view/view_supp_invoice.php?trans_no='+value.trans_no+'\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.trans_no+'</a></td><td class=\'text-center py-1 line-ellipsis \'>'+value.reference+'</td><td class=\'text-center py-1 line-ellipsis \'>'+value.tran_date+'</td><td class=\'text-center text-warning py-1 line-ellipsis \'>'+value.due_date+'</td><td class=\'py-1 line-ellipsis \'>'+value.name+'</td><td class=\'text-center py-1 line-ellipsis \'>'+value.curr_code+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.total+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.remainder+'</td><td class=\'text-center  text-warning py-1 line-ellipsis \'>'+value.days+'</td></tr>');
                }); 
                
                 if(summary=='weekly')
                    drawPurchaseSummaryChartMonthly(resp.purchase_summary_chart_data.day,false);
                else
                    drawPurchaseSummaryChartMonthly(resp.purchase_summary_chart_data.month,true);  
                    
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
        getPurchaseData('month');
           $( '#weekly-purchase-summary' ).click(function() {
              $('#purchase-summary-chart').empty();
              getPurchaseData('weekly');
              $('#weekly-purchase-summary').addClass('btn-primary glow' );
              $('#monthly-purchase-summary').removeClass('btn-primary glow' );
              $('#monthly-purchase-summary').addClass('btn-light-primary' );
            });
            $( '#monthly-purchase-summary' ).click(function() {
              $('#purchase-summary-chart').empty();
              getPurchaseData('month');
              $('#monthly-purchase-summary').addClass('btn-primary glow' );
              $('#weekly-purchase-summary').removeClass('btn-primary glow' );
              $('#weekly-purchase-summary').addClass('btn-light-primary' );
            });
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-pin font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Suppliers") . "</div>\n";
    echo "                                                <h5 id='supplierCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-purchase-tag-alt font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Purchasable Items") . "</div>\n";
    echo "                                                <h5 id='purchasableitemsCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-receipt font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("New Orders") . "</div>\n";
    echo "                                                <h5 id='orderCount' class='mb-0'>0</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-file font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Invoices") . "</div>\n";
    echo "                                                <h5 id='invoiceCount' class='mb-0'>0</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";
    echo "                        <div class='card'>\n";
    echo "                            <div class='row'>\n";
    echo "                                <!-- Order Summary Starts -->\n";
    echo "                                <div class='col-md-8 col-12 order-summary border-right pr-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Purchase Summary") . "</h4>\n";
    echo "                                            <div class='d-flex'>\n";
    echo "                                                <button type='button' id='weekly-purchase-summary' class='btn btn-sm btn-light-primary mr-1'>" . _("Weekly") . "</button>\n";
    echo "                                                <button type='button' id='monthly-purchase-summary' class='btn btn-sm btn-primary glow'>" . _("Monthly") . "</button>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='purchase-summary-chart'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";

    echo "                                <!-- Sales History Starts -->\n";
    echo "                                <div class='col-md-4 col-12 pl-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Suppliers") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topSuppliersList' class='card-body pb-1 ' style='max-height: 200px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                        <div class='card-footer border-top pb-md-0'>\n";
    echo "                                            <h5>" . _("Total Purchases") . "</h5>\n";
    echo "                                            <span id='totalPurchase' class='text-primary text-bold-500'></span>\n";
    echo "                                            <div class='progress progress-bar-primary progress-sm mt-50 mb-md-50'>\n";
    echo "                                                <div class='progress-bar' id='progress_bar' role='progressbar' aria-valuenow='78' style='width:78%'></div>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "                        </div>\n";
    echo "                    </div>\n";

    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-12 align-self-stretch'>\n";

    echo "<div class='card  ' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Overdue Purchase Invoices") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_purchase_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th class='text-center '>#</th>\n";
    echo "                <th class='text-center '>" . _("Ref.") . "</th>\n";
    echo "                <th class='text-center '>" . _("Date") . "</th>\n";
    echo "                <th class='text-center '>" . _("Due Date") . "</th>\n";
    echo "                <th>" . _("Supplier") . "</th>\n";
    echo "                <th class='text-center '>" . _("Currency") . "</th>\n";
    echo "                <th class='text-right '>" . _("Total") . "</th>\n";
    echo "                <th class='text-right '>" . _("Remainder") . "</th>\n";
    echo "                <th class='text-center '>" . _("Days") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-overdue-purchase-invoices-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";


    echo "</div>\n";


    echo "</section>\n";


}

function inventory_dashboard()
{
    global $path_to_root, $Ajax;

    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });
        
        var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";

     function drawValuesByCategoryChart(data){
        
         var options = {
             series: data.series,
         chart: {
            type: 'pie',
            height: 260
         },
         legend:{
            show: false,
         },
         fill: {
            type: 'gradient',
         },
         labels: data.labels,
          plotOptions: {
            pie: {
              dataLabels: {
                
                offset: 0,
                minAngleToShowLabel: 10
              }
            }
          }
        };
       

        $('#categoryValues').empty();
        var categoryValues = new ApexCharts(document.querySelector(\"#categoryValues\"), options);
        categoryValues.render();
     }
        
     function drawInventoryTurnOverChartYearly(mdata){
            var inventoryTurnOverChartOptions = {
            chart: {
              height: 270,
              type: 'area',
              toolbar: {
                show: false,
              }
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: \"vertical\",
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
            series: [{
              name: 'Value',
              data: mdata.series,
              type: 'area',
            }],
        
            xaxis: {
              offsetY: 0,
              categories: mdata.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            yaxis: {
              tickAmount: 4,
              floating: false,
              labels: {
                show: false,
                style: {
                  colors: '#8e8da4',
                },
                offsetY: -7,
                offsetX: 0,
              },
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false
              }
            },
            tooltip: {
              x: { show: false }
            },
            grid: {
                show: true,
                strokeDashArray: 4,
                yaxis: {
                    lines: {
                        offsetX: -30
                    }
                }
            },
          }
        
          var inventoryTurnOverYearly = new ApexCharts(
            document.querySelector(\"#inventory-turn-over\"),
            inventoryTurnOverChartOptions
          );
        
          inventoryTurnOverYearly.render();
    }
    
    function getInventoryData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'inventory', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#itemsSoldCount').text(resp.items_sold_count);
                $('#salesCount').text(resp.sales_count);
                $('#purchasedCount').text(resp.purchased_count);
                $('#purchasedOrderCount').text(resp.purchased_order_count);
                
                $('#table-top-sold-items-tbody').empty();
                $.each(resp.top_sold_items, function(key,value) {
                  $('#table-top-sold-items-tbody').append('<tr><td class=\'py-1 \'>'+value.description+'</td><td class=\'text-right  text-primary py-1 line-ellipsis \'>'+value.total+'</td><td class=\'py-1 line-ellipsis text-right \'>'+value.costs+'</td><td class=\'text-right text-warning py-1 line-ellipsis \'>'+value.qty+'</td></tr>');
                }); 
                
                drawValuesByCategoryChart(resp.values_by_category);
                drawInventoryTurnOverChartYearly(resp.inventory_turnover);

                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
       getInventoryData();
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch' style=\"display:grid;\">\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-label font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Items Sold") . "</div>\n";
    echo "                                                <h5 id='itemsSoldCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-cart font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Sales Value") . "</div>\n";
    echo "                                                <h5 id='salesCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-purchase-tag font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Purchase Value") . "</div>\n";
    echo "                                                <h5 id='purchasedCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-box font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Purchase Order Value") . "</div>\n";
    echo "                                                <h5 id='purchasedOrderCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";

    echo "                        <div class='card'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Inventory TurnOver") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='inventory-turn-over'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                        </div>\n";


    echo "                    </div>\n";


    echo "</div>\n";


    echo "<div class='row'>\n";
    echo "    <div class='col-xl-8 col-12 align-self-stretch'>\n";


    echo "                        <div class='card' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Top Sold Items") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-top-sold-items' class='table table-borderless table-striped table-overdue-recurrent-invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th >" . _("Item") . "</th>\n";
    echo "                <th class='text-right '>" . _("Sales") . "</th>\n";
    echo "                <th class='text-right '>" . _("Costs") . "</th>\n";
    echo "                <th class='text-right '>" . _("Quantity") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-top-sold-items-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "                            </div>\n";


    echo "    </div>\n";
    echo "    <div class='col-xl-4 col-12 align-self-stretch'>\n";


    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Values By Category") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='categoryValues' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";
    echo "    </div>\n";

    echo "</div>\n";

    echo "</div>\n";


    echo "</section>\n";


}

function manufacture_dashboard()
{
    global $path_to_root, $Ajax;


    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";
    
    function drawCatvalueChart(data){
    var options = {
          series: data.series,
          chart: {
          height: 260,
          type: 'pie',
        },
        fill: {
          type: 'gradient',
        }, 
        legend: {
           show: false,
          offsetY: -15,
        },  
        yaxis: {
          labels: {
            formatter: function (value) {
                let vc = 0;
                for (var i=0; i < data.sersf.length; i++) {
                    if (data.sersf[i].key === value) {
                        vc = data.sersf[i].value;
                    }
                }
              return vc;
             }
           },
        },
        plotOptions: {
          radialBar: {
            dataLabels: {
              name: {
                fontSize: '17px',
              },
              value: {
                fontSize: '11px',
              },
              total: {
                show: true,
                label: '" . _("Total") . "',
                formatter: function (w) {
                  // By default this function returns the average of all series. The below is just an example to show the use of custom formatter function
                  return data.sum;
                }
              }
            }
          }
        },
        labels: data.categories,
        };
        $('#catValues').empty();
        var catValues = new ApexCharts(document.querySelector(\"#catValues\"), options);
        catValues.render();
    }
    
    function drawInventoryTurnOverChartYearly(mdata){
            var inventoryTurnOverChartOptions = {
            chart: {
              height: 270,
              type: 'area',
              toolbar: {
                show: false,
              }
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: \"vertical\",
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
            series: [{
              name: 'Value',
              data: mdata.series,
              type: 'area',
            }],
        
            xaxis: {
              offsetY: 0,
              categories: mdata.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            yaxis: {
              tickAmount: 4,
              floating: false,
              labels: {
                show: true,
                style: {
                  colors: '#8e8da4',
                },
                offsetY: -7,
                offsetX: 0,
              },
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false
              }
            },
            tooltip: {
              x: { show: false }
            },
            grid: {
                show: true,
                strokeDashArray: 4,
                yaxis: {
                    lines: {
                        offsetX: -30
                    }
                }
            },
          }
        
          var inventoryTurnOverYearly = new ApexCharts(
            document.querySelector(\"#inventory-turn-over\"),
            inventoryTurnOverChartOptions
          );
        
          inventoryTurnOverYearly.render();
    }
    

    function getManuData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'manu', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#manuCount').text(resp.manu_count);
                $('#outWoCount').text(resp.out_wo_count);
                $('#woCount').text(resp.wo_count);
                $('#overdueWoCount').text(resp.overdue_count);
                $('#topManuItemList').empty();
                $.each(resp.top_manu_items, function(key,value) {
                  $('#topManuItemList').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.description+'</p><small class=\'text-info\'>Cost : '+value.total+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem;min-width: 80px;\'>'+value.qty+'</h7></div><hr class=\'hr-1 m-0\'>');
                });
                drawInventoryTurnOverChartYearly(resp.inventory_turnover);  
                drawCatvalueChart(resp.cat_values)
                $('#table-overdue-work-orders-tbody').empty();
                $.each(resp.overdue_work_orders, function(key,value) {
                  $('#table-overdue-work-orders-tbody').append('<tr><td class=\'text-center py-1 line-ellipsis \'><a href=\'$path_to_root/manufacturing/view/work_order_view.php?trans_no='+value.id+'\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.id+'</a></td><td class=\'text-center py-1 line-ellipsis \'>'+value.date_+'</td><td class=\'text-center py-1 line-ellipsis \'>'+value.location_name+'</td><td class=\'py-1 line-ellipsis \'>'+value.description+'</td><td class=\'text-center  text-warning py-1 line-ellipsis \'>'+value.required_by+'</td></tr>');
                }); 
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
       getManuData();
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";
    echo "                        <div class='card'>\n";
    echo "                            <div class='row'>\n";
    echo "                                <!-- Order Summary Starts -->\n";
    echo "                                <div class='col-md-8 col-12 order-summary border-right pr-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Inventory TurnOver") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='inventory-turn-over'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                                <!-- Sales History Starts -->\n";
    echo "                                <div class='col-md-4 col-12 pl-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Items") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topManuItemList' class='card-body pb-1 ' style='max-height: 270px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "                        </div>\n";
    echo "                    </div>\n";


    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-factory font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Manufactured Items") . "</div>\n";
    echo "                                                <h5 id='manuCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-bullseye font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("OutStanding WOs") . "</div>\n";
    echo "                                                <h5 id='outWoCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-git-compare font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Work Orders") . "</div>\n";
    echo "                                                <h5 id='woCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-data font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Overdue WOs") . "</div>\n";
    echo "                                                <h5 id='overdueWoCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'>\n";


    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Top Categories") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='catValues' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "    </div>\n";
    echo "</div>\n";

    echo "    </div>\n";

    echo "    <div class='col-xl-8 col-12 align-self-stretch'>\n";


    echo "<div class='card  ' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Overdue Work Orders") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue-work-orders' class='table table-borderless table-striped table-overdue-work-orders mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th class='text-center '>#</th>\n";
    echo "                <th class='text-center '>" . _("Date") . "</th>\n";
    echo "                <th class='text-center '>" . _("Location") . "</th>\n";
    echo "                <th>Item</th>\n";
    echo "                <th class='text-center '>" . _("Required By") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-overdue-work-orders-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";


    echo "    </div>\n";


    echo "</div>\n";


    echo "</section>\n";


}

function fixed_assets_dashboard()
{

    global $path_to_root, $Ajax;

    $dash_js = "
        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";
    
   function drawFACatvalueChart(data){
    var options = {
          series: data.series,
          chart: {
          height: 260,
          type: 'donut',
        },
        legend: {
            show: false,
        },
        fill:{
            type: 'gradient',
        },
        plotOptions: {
          radialBar: {
            dataLabels: {
              name: {
                fontSize: '17px',
              },
              value: {
                fontSize: '11px',
              },
              total: {
                show: true,
                label: '" . _("Total") . "',
                formatter: function (w) {
                  // By default this function returns the average of all series. The below is just an example to show the use of custom formatter function
                  return data.sum;
                }
              }
            }
          }
        },
        labels: data.categories,
        };
        $('#catFAValues').empty();
        var catFAValues = new ApexCharts(document.querySelector(\"#catFAValues\"), options);
        catFAValues.render();
    }
    
    function drawInventoryFATurnOverChartYearly(mdata){
            var inventoryFATurnOverChartOptions = {
            chart: {
              height: 270,
              type: 'area',
              toolbar: {
                show: false,
              }
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: \"vertical\",
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
            series: [{
              name: 'Value',
              data: mdata.series,
              type: 'area',
            }],
        
            xaxis: {
              offsetY: 0,
              categories: mdata.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            yaxis: {
              tickAmount: 4,
              floating: false,
              labels: {
                show: true,
                style: {
                  colors: '#8e8da4',
                },
                offsetY: -7,
                offsetX: 0,
              },
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false
              }
            },
            tooltip: {
              x: { show: false }
            },
            grid: {
                show: true,
                strokeDashArray: 4,
                yaxis: {
                    lines: {
                        offsetX: -30
                    }
                }
            },
          }
        
          var inventoryFATurnOverYearly = new ApexCharts(
            document.querySelector(\"#inventory-fa-turn-over\"),
            inventoryFATurnOverChartOptions
          );
        
          inventoryFATurnOverYearly.render();
    }

    

    function getAssetData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'assets', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#assetCount').text(resp.assets_count);
                $('#catCount').text(resp.asset_cat_count);
                $('#classCount').text(resp.class_count);
                $('#locCount').text(resp.location_count);
                $('#topFAItemList').empty();
                $.each(resp.top_fa_items, function(key,value) {
                  $('#topFAItemList').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.description+'</p><small class=\'text-info\'>Cost : '+value.total+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem;min-width: 80px;\'>'+value.qty+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
                drawInventoryFATurnOverChartYearly(resp.inventory_turnover_fa);  
                drawFACatvalueChart(resp.cat_values_fa)
                
                 $('#table-overdue-purchase-invoices-tbody').empty();
                 $.each(resp.overdue_purchase_invoices_fa, function(key,value) {
                  $('#table-overdue-purchase-invoices-tbody').append('<tr><td class=\'text-center py-1 line-ellipsis \'><a href=\'$path_to_root/purchasing/view/view_supp_invoice.php?trans_no='+value.trans_no+'&trans_type=20\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.trans_no+'</a></td><td class=\'text-center py-1 line-ellipsis \'>'+value.tran_date+'</td><td class=\'text-center text-warning py-1 line-ellipsis \'>'+value.due_date+'</td><td class=\'py-1 line-ellipsis \'>'+value.supp_name+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.total+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.remainder+'</td><td class=\'text-center  text-warning py-1 line-ellipsis \'>'+value.days+'</td></tr>');
                }); 
                
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }
        $(document).ready(function() {
       getAssetData();
      });
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }
    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";
    echo "                        <div class='card'>\n";
    echo "                            <div class='row'>\n";
    echo "                                <!-- fixed asset Starts -->\n";
    echo "                                <div class='col-md-8 col-12 order-summary border-right pr-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Inventory TurnOver Fixed Assets") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='inventory-fa-turn-over'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                                <!-- Fixed Assets History Starts -->\n";
    echo "                                <div class='col-md-4 col-12 pl-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Fixed Assets") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topFAItemList' class='card-body pb-1 ' style='max-height: 270px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "                        </div>\n";
    echo "                    </div>\n";


    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-building font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Fixed Assets") . "</div>\n";
    echo "                                                <h5 id='assetCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-category font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Categories") . "</div>\n";
    echo "                                                <h5 id='catCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-sitemap font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Classes") . "</div>\n";
    echo "                                                <h5 id='classCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-store-alt font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Locations") . "</div>\n";
    echo "                                                <h5 id='locCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";

    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'>\n";


    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Values By Category") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='catFAValues' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";
    echo "</div>\n";

    echo "</div>\n";

    echo "    <div class='col-xl-8 col-12 align-self-stretch'>\n";

    echo "<div class='card  ' style='height: 350px;'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Overdue Purchase Invoices") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th class='text-center '>#</th>\n";
    echo "                <th class='text-center '>" . _("Date") . "</th>\n";
    echo "                <th class='text-center '>" . _("Due Date") . "</th>\n";
    echo "                <th>" . _("Supplier") . "</th>\n";
    echo "                <th class='text-right '>" . _("Total") . "</th>\n";
    echo "                <th class='text-right '>" . _("Remainder") . "</th>\n";
    echo "                <th class='text-center '>" . _("Days") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-overdue-purchase-invoices-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";

    echo "    </div>\n";

    echo "</div>\n";

    echo "</div>\n";

    echo "</section>\n";
}

function dimensions_dashboard()
{

    global $path_to_root, $Ajax;

    $dash_js = "
        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";

    function getDimensionsData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'proj', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#dimensionsCount').text(resp.dim_count);
                $('#outstandingCount').text(resp.outstanding_dim_count);
                $('#currentCount').text(resp.current_count); 
                $('#overdueCount').text(resp.overdue_dims);

                 $('#table-dimensions').empty();
                 $.each(resp.top_dimensions, function(key,value) {
                  $('#table-dimensions').append('<tr><td class=\'py-1 line-ellipsis \'>'+value.reference+value.name+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.total+'</td></tr>');
                });
                
                 $('#table-outstanding-dimensions-tbody').empty();
                $.each(resp.outstanding_dimensions, function(key,value) {
                  $('#table-outstanding-dimensions-tbody').append('<tr><td class=\'text-center py-1 line-ellipsis \'><a href=\'$path_to_root/dimensions/view/view_dimension.php?trans_no='+value.id+'\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.id+'</a></td><td class=\'text-center py-1 line-ellipsis \'>'+value.reference+'</td><td class=\'py-1 line-ellipsis \'>'+value.name+'</td><td class=\'text-center text-info py-1 line-ellipsis \'>'+value.type_+'</td><td class=\'text-center  py-1 line-ellipsis \'>'+value.date_+'</td><td class=\'text-center text-warning py-1 line-ellipsis \'>'+value.due_date+'</td></tr>');
                }); 
                
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }
        $(document).ready(function() {
       getDimensionsData();
      });
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }
    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "<div class='col-xl-8 col-12 order-summary pr-md-0'>\n";
    echo "                        <div class='card'>\n";
    echo "                                <!-- Dimensions Starts -->\n";
    echo "    <div class='card-header d-flex justify-content-between  pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Top Dimensions") . " </h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'style='height: 250px;'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th>" . _("DIMENSION") . "</th>\n";
    echo "                <th class='text-right '>" . _("Amount") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-dimensions'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";

    echo "                    </div>\n";


    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-collection font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Dimensions") . "</div>\n";
    echo "                                                <h5 id='dimensionsCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-detail font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Outstanding") . "</div>\n";
    echo "                                                <h5 id='outstandingCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-tab font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Currents") . "</div>\n";
    echo "                                                <h5 id='currentCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxl-stack-overflow font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Overdue") . "</div>\n";
    echo "                                                <h5 id='overdueCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";
    echo "    </div>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-12 align-self-stretch'>\n";

    echo "<div class='card  ' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Outstanding Dimensions") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th class='text-center '>#</th>\n";
    echo "                <th class='text-center '>" . _("Reference") . "</th>\n";
    echo "                <th>" . _("Name") . "</th>\n";
    echo "                <th class='text-center '>" . _("Type") . "</th>\n";
    echo "                <th class='text-center '>" . _("Date") . "</th>\n";
    echo "                <th class='text-center '>" . _("Due Date") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-outstanding-dimensions-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";


    echo "</div>\n";

    echo "</div>\n";

    echo "</section>\n";
}

function gl_dashboard()
{
    global $path_to_root, $Ajax;


    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";

    function drawClassBalancesChart(data){
    
        var options = {
            chart: {
                type: 'radialBar',
                height: 320,
                offsetY: -30,
                offsetX: 20
            },
            plotOptions: {
                radialBar: {
                  size: undefined,
                  inverseOrder: false,
                  hollow: {
                    margin: 5,
                    size: '48%',
                    background: 'transparent',
                  },
                  dataLabels:{
                    total: {
                        show: true,
                        label: 'Total',
                    }
                  },
                  track: {
                    show: true,
                    background: '#40475D',
                    strokeWidth: '10%',
                    opacity: 1,
                    margin: 3, // margin is in pixels
                  },
                },
            },
            series: data.series,
            labels: data.categories,
            legend: {
                show: true,
                position: 'left',
                offsetX: -30,
                offsetY: 10,
              
            },
            fill: {
                type: 'gradient',
                gradient: {
                  shade: 'dark',
                  type: 'horizontal',
                  shadeIntensity: 0.5,
                  inverseColors: true,
                  opacityFrom: 1,
                  opacityTo: 1,
                  stops: [0, 100]
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        width: 300
                    },
                    legend: {
                        offsetY: 10,
                        position: 'bottom'
                    }
                }
            }],
        };
        var options = {
            chart: {
                height: 400,
                type: 'donut',
            },
            plotOptions: {
                pie: {
                    startAngle: -90,
                    endAngle: 90,
                    offsetY: 10
                }
            },
            series: data.series,
            labels: data.categories,
            legend: {
                show: true,
                position: 'left',
                offsetX: -30,
                offsetY: 10,
              
            },
            grid: {
                padding: {
                    bottom: -80
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        height: 200
                    },
                    legend: {
                        position: 'bottom'
                    }
                }
            }]
        };
            $('#classBalances').empty();
            var classBalances= new ApexCharts(document.querySelector(\"#classBalances\"), options);
            classBalances.render();
        }
    
    function drawReceivablesByAgeChart(data){
      var options = {
        series: data.series,
        chart: {
            height: 260,
            type: 'donut'
          },
          fill: {
              type: 'gradient',
            },
          labels: data.labels,
          legend:{
            show: false,
            },
          plotOptions: {
            pie: {
              dataLabels: {
                offset: 0
              }
            }
          }
      };
      $('#receivablesByAge').empty();
      var receivablesByAge= new ApexCharts(document.querySelector(\"#receivablesByAge\"), options);
      receivablesByAge.render();
    }
    
    function drawGlPerformanceChart(datax){
        var options = {
            series: [
                {
                    name: '" . _("Sales") . "',
                    data: datax.series,
                },
                {
                    name: '" . _("Costs") . "',
                    data: datax.series1,
                }
            ],
            chart: {
                type: 'bar',
                height: 270,
                toolbar: false,
            },
            dataLabels: {
                enabled: true,
                offsetY: 2,
                formatter: function (val) {
                  return (val / 1).toFixed(0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                },
                style: {
                  fontSize: '8px',
                  colors: [primary, warning, '#999999']
                }
              },
              plotOptions: {
                bar: {
                  horizontal: false,
                  columnWidth: '50%',
                  dataLabels: {
                    position: 'top',
                    maxItems: 100,
                    hideOverflowingLabels: true,
                    orientation: 'vertical'
                  }
                }
              },
              stroke: {
                width: 1,
                colors: ['#fff']
              },
              colors: [primary, warning, '#999999'],
              xaxis: {
                categories: datax.categories
              },
              yaxis: {
                labels: {
                  formatter: function (val) {
                    return (val / 1).toFixed(0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                  },
                }
              },
              grid: {
                xaxis: {
                  lines: {
                    show: false
                  }
                },
                yaxis: {
                  lines: {
                    show: true
                  }
                }
              },
        };
        $('#glPerformance').empty();
        var glPerformance= new ApexCharts(document.querySelector(\"#glPerformance\"), options);
        glPerformance.render();
    }
    
    function drawCashFlowChart(mdata,mode){
            var cashFlowChartOptions = {
            chart: {
              height: 270,
              type: 'area',
              
              toolbar: {
                show: false,
              },
              
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: \"vertical\",
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
            series: [{
              name: 'Value',
              data: mdata.series,
              type: 'area',
            }],
        
            xaxis: {
              offsetY: -2,
              categories: mdata.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            yaxis: {
              offsetY: -2,
              categories: mdata.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: false,
                style: {
                  colors: secondary
                }
              }
            },
            tooltip: {
              x: { show: false }
            },
          }
        
          var cashFlowChartMonthly = new ApexCharts(
            document.querySelector(\"#cash-flow-chart\"),
            cashFlowChartOptions
          );
        
          cashFlowChartMonthly.render();
    }
    

    function getGlData(datam) {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'gl', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#receivablesCount').text(resp.receivables_count);
                $('#payablesCount').text(resp.payables_count);
                $('#todayDepositsCount').text(resp.today_deposits_count);
                $('#todayPaymentsCount').text(resp.today_payments_count);

                $('#topDebtorList').empty();
                $.each(resp.top_debtors, function(key,value) {
                  $('#topDebtorList').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.name+'</p><small class=\'text-info\'>'+value.debtor_ref+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem;min-width:100px;\'>'+value.total+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
                $('#table-bank-balances-tbody').empty();
                $.each(resp.bank_balances, function(key,value) {
                  $('#table-bank-balances-tbody').append('<tr><td class=\'py-1 line-ellipsis \'><a href=\'$path_to_root/gl/inquiry/bank_inquiry.php?bank_account='+value.bank_act+'\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.bank_account_name+'</a></td><td class=\'text-center   py-1 line-ellipsis \'>'+value.bank_curr_code+'</td><td class=\'py-1 text-right text-primary line-ellipsis \'>'+value.balance+'</td></tr>');
                }); 
                
                drawClassBalancesChart(resp.class_balances);
                drawReceivablesByAgeChart(resp.receivables_by_age);
                drawGlPerformanceChart(resp.gl_performance);
  
                if(datam === 'month')
                    drawCashFlowChart(resp.cash_flow_chart_data.month);  
                else
                   drawCashFlowChart(resp.cash_flow_chart_data.year,true);  
           
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
       getGlData();
       $( '#monthly-cash-flow' ).click(function() {
            getGlData('month');
          $('#cash-flow-chart').empty();
          $('#monthly-cash-flow').addClass('btn-primary glow' );
          $('#yearly-cash-flow').removeClass('btn-primary glow' );
          $('#yearly-cash-flow').addClass('btn-light-primary' );
        });
        $( '#yearly-cash-flow' ).click(function() {
            getGlData('year');
          $('#cash-flow-chart').empty();
          $('#yearly-cash-flow').addClass('btn-primary glow' );
          $('#monthly-cash-flow').removeClass('btn-primary glow' );
          $('#monthly-cash-flow').addClass('btn-light-primary' );
        });
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-group font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Receivables") . "</div>\n";
    echo "                                                <h5 id='receivablesCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-detail font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Payables") . "</div>\n";
    echo "                                                <h5 id='payablesCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-voice font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Today Deposits") . "</div>\n";
    echo "                                                <h5 id='todayDepositsCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-globe font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Today Payments") . "</div>\n";
    echo "                                                <h5 id='todayPaymentsCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12 dashboard-order-summary'>\n";
    echo "                        <div class='card'>\n";
    echo "                            <div class='row'>\n";
    echo "                                <!-- Order Summary Starts -->\n";
    echo "                                <div class='col-md-8 col-12 order-summary border-right pr-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>" . _("Cash Flow") . "</h4>\n";
    echo "                                            <div class='d-flex'>\n";
    echo "                                                <button type='button' id='monthly-cash-flow' class='btn btn-sm btn-light-primary mr-1'>" . _("Monthly") . "</button>\n";
    echo "                                                <button type='button' id='yearly-cash-flow' class='btn btn-sm btn-primary glow'>" . _("Yearly") . "</button>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='cash-flow-chart'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                                <!-- Sales History Starts -->\n";
    echo "                                <div class='col-md-4 col-12 pl-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Debtors") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topDebtorList' class='card-body pb-1 ' style='max-height: 270px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "                        </div>\n";
    echo "                    </div>\n";


    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";


    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Class Balances") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='classBalances' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";


    echo "    </div>\n";


    echo "    </div>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";


    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Receivables By Age") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='receivablesByAge' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";


    echo "    </div>\n";

    echo "    </div>\n";

    echo "</div>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";

    echo "        <div class='card  ' style='height: 350px'>\n";
    echo "             <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "                 <h4 class='card-title'>" . _("Bank Account Balances") . "</h4>\n";
    echo "            </div>\n";
    echo "            <div class='table-responsive px-2 mb-1'>\n";
    echo "              <!-- table start -->\n";
    echo "                <table id='table-bank-balances' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "                    <thead>\n";
    echo "                        <tr>\n";
    echo "                            <th >" . _("Account") . "</th>\n";
    echo "                            <th class='text-center '>" . _("Currency") . "</th>\n";
    echo "                            <th class='text-right '>" . _("Balance") . "</th>\n";
    echo "                        </tr>\n";
    echo "                    </thead>\n";
    echo "                    <tbody id='table-bank-balances-tbody'>\n";
    echo "                    </tbody>\n";
    echo "                </table>\n";
    echo "        <!-- table ends -->\n";
    echo "                <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "        </div>\n";

    echo "    </div>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";
    echo "        <div class='card  ' style='height: 350px'>\n";
    echo "             <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "                 <h4 class='card-title'>" . _("Last 10 Weeks Performance") . "</h4>\n";
    echo "            </div>\n";
    echo "            <div class='card-body' style='position: relative;'>\n";
    echo "                <div id='bar-chart'><div id='glPerformance' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "            </div>\n";
    echo "        </div>\n";

    echo "    </div>\n";
    echo "</div>\n";

    echo "</section>\n";


}

function hr_dashboard()
{
    global $path_to_root, $Ajax;


    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";
    
    function drawEmployeesByDepartmentChart(data){
        var options = {
             series: data.series,
         chart: {
            type: 'donut',
            height: 260,
         },
         fill:{
            type: 'gradient'
         },
         labels: data.labels,
            legend:{
            show: false,
         },
          plotOptions: {
            pie: {
              dataLabels: {
                offset: 0,
                minAngleToShowLabel: 10
              }
            }
          }
        };
        
        $('#employeesByDepartment').empty();
        var employeesByDepartment = new ApexCharts(document.querySelector(\"#employeesByDepartment\"), options);
        employeesByDepartment.render();
    }
    
    function drawEmployeesByAgesChart(data){

        var options = {
            series: data.series,
            chart: {
                type: 'bar',
                height: 270,
                toolbar: {
                show: false,
              },
            },
            dataLabels: {
                enabled: true,
                offsetY: 2,
                formatter: function (val) {
                  return (val / 1).toFixed(0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                },
                style: {
                  fontSize: '8px',
                  colors: ['#1a8cff', '#ff6600', '#999999']
                }
              },
              plotOptions: {
                bar: {
                  horizontal: false,
                  columnWidth: '50%',
                  dataLabels: {
                    position: 'top',
                    maxItems: 100,
                    hideOverflowingLabels: true,
                    orientation: 'vertical'
                  }
                }
              },
              stroke: {
                width: 1,
                colors: ['#fff']
              },
              colors: ['#1a8cff', '#ff6600', '#999999'],
              xaxis: {
                categories: data.categories
              },
              yaxis: {
                labels: {
                  formatter: function (val) {
                    return (val / 1).toFixed(0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                  },
                }
              },
              grid: {
                xaxis: {
                  lines: {
                    show: false
                  }
                },
                yaxis: {
                  lines: {
                    show: true
                  }
                }
              },
        };
        
        $('#employeesByAges').empty();
        var employeesByAges = new ApexCharts(document.querySelector(\"#employeesByAges\"), options);
        employeesByAges.render();
    }
    
    function drawEmployeeTrendChart(data){
            var employeeTrendChartOptions = {
            chart: {
              height: 270,
              type: 'area',
              stacked: false,
              toolbar: {
                show: false,
              },
              
            },
            colors: [primary, primary],
            dataLabels: {
              enabled: false
            },
            stroke: {
              curve: 'smooth',
              width: 2.5,
              dashArray: [0, 8]
            },
            fill: {
              type: 'gradient',
              gradient: {
                inverseColors: false,
                shade: 'light',
                type: \"vertical\",
                gradientToColors: [light_primary, primary],
                opacityFrom: 0.7,
                opacityTo: 0.55,
                stops: [0, 80, 100]
              }
            },
             series: data.series,

            xaxis: {
              offsetY: 0,
              categories: data.categories,
              axisBorder: {
                show: false,
              },
              axisTicks: {
                show: false,
              },
              labels: {
                show: true,
                style: {
                  colors: secondary
                }
              }
            },
            tooltip: {
              x: { show: false }
            },
          }
          var employeeTrendChartMonthly = new ApexCharts(
            document.querySelector(\"#employee-trend-chart\"),
            employeeTrendChartOptions
          );
        
          employeeTrendChartMonthly.render();
    }
    
    
    function drawExppenseByDimChart(data){

        var options = {
            series: data.series,
            chart: {
                type: 'bar',
                height: 270,
                toolbar: {
                show: false,
              },
            },
            dataLabels: {
                enabled: true,
                offsetY: 2,
                formatter: function (val) {
                  return (val / 1).toFixed(2).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                },
                style: {
                  fontSize: '8px',
                  colors: ['#1a8cff', '#ff6600', '#999999']
                }
              },
              plotOptions: {
                bar: {
                  horizontal: false,
                  columnWidth: '50%',
                  dataLabels: {
                    position: 'top',
                    maxItems: 100,
                    hideOverflowingLabels: true,
                    orientation: 'vertical'
                  }
                }
              },
              stroke: {
                width: 1,
                colors: ['#fff']
              },
              colors: ['#1a8cff', '#ff6600', '#999999'],
              xaxis: {
                categories: data.categories
              },
              yaxis: {
                labels: {
                  formatter: function (val) {
                    return (val / 1).toFixed(2).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                  },
                }
              },
              grid: {
                xaxis: {
                  lines: {
                    show: false
                  }
                },
                yaxis: {
                  lines: {
                    show: true
                  }
                }
              },
        };
        
        $('#expenseByDim').empty();
        var expenseByDim = new ApexCharts(document.querySelector(\"#expenseByDim\"), options);
        expenseByDim.render();
    }
    
    function drawEmployeesByNationalityChart(data){
        var options = {
             series: data.series,
         chart: {
            type: 'pie',
            height: 260,
         },
         fill:{
            type: 'gradient'
         },
         labels: data.labels,
            legend:{
            show: false,
         },
          plotOptions: {
            pie: {
              dataLabels: {
                offset: 0,
                minAngleToShowLabel: 10
              }
            }
          }
        };
        
        $('#employeesByNationality').empty();
        var employeesByNationality = new ApexCharts(document.querySelector(\"#employeesByNationality\"), options);
        employeesByNationality.render();
    }

    function drawEmployeeTurnOverChart(data){

        var options = {
            series: data.series,
            chart: {
                type: 'line',
                height: 270,
                toolbar: {
                show: false,
              },
            },
            dataLabels: {
                enabled: true,
                offsetY: 2,
                formatter: function (val) {
                  return (val / 1).toFixed(0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                },
                style: {
                  fontSize: '8px',
                  colors: ['#1a8cff', '#ff6600', '#999999']
                }
              },
              plotOptions: {
                bar: {
                  horizontal: false,
                  columnWidth: '50%',
                  dataLabels: {
                    position: 'top',
                    maxItems: 100,
                    hideOverflowingLabels: true,
                    orientation: 'vertical'
                  }
                }
              },
              stroke: {
                width: 1,
                colors: ['#fff']
              },
              colors: ['#1a8cff', '#ff6600', '#999999'],
              xaxis: {
                categories: data.categories
              },
              yaxis: {
                labels: {
                  formatter: function (val) {
                    return (val / 1).toFixed(0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                  },
                }
              },
              grid: {
                xaxis: {
                  lines: {
                    show: false
                  }
                },
                yaxis: {
                  lines: {
                    show: true
                  }
                }
              },
        };
        
        $('#EmployeeTurnOver').empty();
        var EmployeeTurnOver = new ApexCharts(document.querySelector(\"#EmployeeTurnOver\"), options);
        EmployeeTurnOver.render();
    }
    
     function drawEmployeesByGenderChart(data){

        var options = {
            series: data.series,
            chart: {
                type: 'bar',
                height: 270,
                toolbar: {
                show: false,
              },
            },
            dataLabels: {
                enabled: true,
                offsetY: 2,
                formatter: function (val) {
                  return (val / 1).toFixed(2).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                },
                style: {
                  fontSize: '8px',
                  colors: ['#1a8cff', '#ff6600', '#999999']
                }
              },
              plotOptions: {
                bar: {
                  horizontal: false,
                  columnWidth: '50%',
                  dataLabels: {
                    position: 'top',
                    maxItems: 100,
                    hideOverflowingLabels: true,
                    orientation: 'vertical'
                  }
                }
              },
              stroke: {
                width: 1,
                colors: ['#fff']
              },
              colors: ['#1a8cff', '#ff6600', '#999999'],
              xaxis: {
                categories: data.categories
              },
              yaxis: {
                labels: {
                  formatter: function (val) {
                    return (val / 1).toFixed(2).toString().replace(/\B(?=(\d{3})+(?!\d))/g, \",\")
                  },
                }
              },
              grid: {
                xaxis: {
                  lines: {
                    show: false
                  }
                },
                yaxis: {
                  lines: {
                    show: true
                  }
                }
              },
        };
        
        $('#employeesByGender').empty();
        var employeesByGender = new ApexCharts(document.querySelector(\"#employeesByGender\"), options);
        employeesByGender.render();
    }

    function getHrData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'hr', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#employeesCount').text(resp.employees_count);
                $('#docsCount').text(resp.docs_count);
                $('#departmentsCount').text(resp.departments_count);
                $('#unpaidSalariesCount').text(resp.unpaid_salaries_count);
                
                 $('#expensesByDepartment').empty();
                    $.each(resp.expenses_by_departments, function(key,value) {
                    $('#expensesByDepartment').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.dept_name+'</p></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem;min-width:85px;\'>'+value.amt+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
          
                drawExppenseByDimChart(resp.expenses_by_dim)
                drawEmployeesByDepartmentChart(resp.emp_by_dept);
                drawEmployeeTurnOverChart(resp.employee_turnover);
                drawEmployeesByNationalityChart(resp.emp_by_country);
                drawEmployeesByAgesChart(resp.emp_by_ages);
                drawEmployeesByGenderChart(resp.emp_by_gender);
                drawEmployeeTrendChart(resp.employee_trend);
          
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

    $(document).ready(function() {
       getHrData();
    });
    
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-group font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>Employees<br/>&nbsp;</div>\n";
    echo "                                                <h5 id='employeesCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-detail font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>Doc Expiry<br/>&nbsp;</div>\n";
    echo "                                                <h5 id='docsCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 '>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-voice font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>Departments<br/>&nbsp;</div>\n";
    echo "                                                <h5 id='departmentsCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 '>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-globe font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>Unpaid <br/>Salaries</div>\n";
    echo "                                                <h5 id='unpaidSalariesCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "        </div>\n";

    echo "    </div>\n";


    echo "<div class='col-xl-8 col-12'>\n";
    echo "                        <div class='card'>\n";
    echo "                            <div class='row'>\n";
    echo "                                <!-- Order Summary Starts -->\n";
    echo "                                <div class='col-md-8 col-12  border-right pr-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                                            <h4 class='card-title'>Employee Trend</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div class='card-body p-0'>\n";
    echo "                                            <div id='employee-trend-chart'></div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                                <!-- Sales History Starts -->\n";
    echo "                                <div class='col-md-4 col-12 pl-md-0'>\n";
    echo "                                    <div class='card mb-0'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>Expenses by Department</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='expensesByDepartment' class='card-body pb-1 ' style='max-height: 270px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                    </div>\n";
    echo "                                </div>\n";
    echo "                            </div>\n";
    echo "                        </div>\n";
    echo "                    </div>\n";


    echo "</div>\n";//row end


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";

    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>Employees by Nationality</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='pie-chart'><div id='employeesByNationality' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";
    echo "    </div>\n";

    echo "</div>\n";


    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";
    echo "        <div class='card'  style='height: 350px'>\n";
    echo "            <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                <h4 class='card-title'>Expenses By Business</h4>\n";
    echo "            </div>\n";
    echo "            <div class='card-body' style='position: relative;'>\n";
    echo "                <div id='bar-chart'><div id='expenseByDim' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "            </div>\n";
    echo "        </div>\n";
    echo "    </div>\n";

    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";

    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>Employees by Gender</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='pie-chart'><div id='employeesByGender' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";
    echo "    </div>\n";

    echo "</div>\n";


    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";
    echo "        <div class='card'  style='height: 350px'>\n";
    echo "            <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                <h4 class='card-title'>Employee Turnover Yearly</h4>\n";
    echo "            </div>\n";
    echo "            <div class='card-body' style='position: relative;'>\n";
    echo "                <div id='bar-chart'><div id='EmployeeTurnOver' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "            </div>\n";
    echo "        </div>\n";
    echo "    </div>\n";

    echo "</div>\n";


    echo "<div class='row'>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";

    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>Employees by Department</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='pie-chart'><div id='employeesByDepartment' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";
    echo "    </div>\n";

    echo "</div>\n";


    echo "    <div class='col-xl-6 col-12 align-self-stretch'>\n";
    echo "        <div class='card'  style='height: 350px'>\n";
    echo "            <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "                <h4 class='card-title'>Employees by Ages</h4>\n";
    echo "            </div>\n";
    echo "            <div class='card-body' style='position: relative;'>\n";
    echo "                <div id='bar-chart'><div id='employeesByAges' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "            </div>\n";
    echo "        </div>\n";
    echo "    </div>\n";

    echo "</div>\n";

    echo "</section>\n";


}

function project_dashboard()
{
    global $path_to_root, $Ajax;


    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";


   function drawTagvalueChart(data){
    var options = {
          series: data.series,
          chart: {
          height: 260,
          type: 'donut',
        },
        legend:{
            show: false
        },
        plotOptions: {
          radialBar: {
            dataLabels: {
              name: {
                fontSize: '17px',
              },
              value: {
                fontSize: '11px',
              },
              total: {
                show: true,
                label: '" . _("Total") . "',
                formatter: function (w) {
                  // By default this function returns the average of all series. The below is just an example to show the use of custom formatter function
                  return data.sum;
                }
              }
            }
          }
        },
        labels: data.categories,
        };
        $('#tagValues').empty();
        var tagValues = new ApexCharts(document.querySelector(\"#tagValues\"), options);
        tagValues.render();
    }

    function getProjectData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'Projects', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#projectCount').text(resp.project_count);
                $('#estimateCount').text(resp.estimate_count);
                $('#inspectionCount').text(resp.inspection_count);
                $('#projectInvoice').text(resp.project_invoice_count);
          
                 $('#table-projects').empty();
                 $.each(resp.top_projects, function(key,value) {
                  $('#table-projects').append('<tr><td class=\'py-1 line-ellipsis \'>'+value.project_name+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.total+'</td></tr>');
                });
                 $('#table-outstanding-estimates-tbody').empty();
                 $.each(resp.outstanding_estimates, function(key,value) {
                 $('#table-outstanding-estimates-tbody').append('<tr><td class=\'text-center py-1 line-ellipsis \'><a href=\'$path_to_root/modules/Projects/view/view_estimate.php?trans_no='+value.est_id+'&trans_type=est_id\' target=\'_blank\' onclick=\'javascript:openWindow(this.href,this.target); return false;\'>'+value.est_id+'</a></td><td class=\'text-center py-1 line-ellipsis \'>'+value.est_date+'</td><td class=\'py-1 line-ellipsis \'>'+value.project_name+'</td><td class=\'text-right py-1 line-ellipsis \'>'+value.EstValue+'</td><td class=\'py-1 line-ellipsis \'>'+value.real_name+'</td></tr>');
                });
                
                
                drawTagvalueChart(resp.project_value_tag)
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

  $(document).ready(function() {
       getProjectData();
      });
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-group font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Projects") . "</div>\n";
    echo "                                                <h5 id='projectCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-detail font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Estimates") . "</div>\n";
    echo "                                                <h5 id='estimateCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-history font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Inspections") . "</div>\n";
    echo "                                                <h5 id='inspectionCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-data font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Project Invoices") . "</div>\n";
    echo "                                                <h5 id='projectInvoice' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "        </div>\n";

    echo "    </div>\n";

    echo "<div class='col-xl-8 col-12 order-summary border-right pr-md-0'>\n";

    echo "                        <div class='card'>\n";
    echo "                                <!-- Dimensions Starts -->\n";
    echo "    <div class='card-header d-flex justify-content-between  pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Top Projects") . " </h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'style='height: 250px;'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th>" . _("Projects") . "</th>\n";
    echo "                <th class='text-right '>" . _("Amount") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-projects'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";

    echo "                    </div>\n";
    echo "                    </div>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-8 col-12 align-self-stretch'>\n";

    echo "<div class='card  ' style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center pb-1'>\n";
    echo "        <h4 class='card-title'>" . _("Outstanding Estimates") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='table-responsive px-2 mb-1'>\n";
    echo "        <!-- table start -->\n";
    echo "        <table id='table-overdue_invoices' class='table table-borderless table-striped table-overdue_invoices mb-0' style='width: 100%'>\n";
    echo "            <thead>\n";
    echo "            <tr>\n";
    echo "                <th class='text-center '>#</th>\n";
    echo "                <th class='text-center '>" . _("ESTIMATE DATE") . "</th>\n";
    echo "                <th>" . _("PROJECT") . "</th>\n";
    echo "                <th class='text-right '>" . _("ESTIMATE VALUE") . "</th>\n";
    echo "                <th class='text-center '>" . _("Entered By") . "</th>\n";
    echo "            </tr>\n";
    echo "            </thead>\n";
    echo "            <tbody id='table-outstanding-estimates-tbody'>\n";

    echo "            </tbody>\n";
    echo "        </table>\n";
    echo "        <!-- table ends -->\n";
    echo "        <div class='ps__rail-x' style='left: 0px; bottom: 0px;'><div class='ps__thumb-x' tabindex='0' style='left: 0px; width: 0px;'></div></div><div class='ps__rail-y' style='top: 0px; right: 0px;'><div class='ps__thumb-y' tabindex='0' style='top: 0px; height: 0px;'></div></div></div>\n";
    echo "</div>\n";

    echo "</div>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'>\n";

    echo "<div class='card'  style='height: 350px'>\n";
    echo "    <div class='card-header d-flex justify-content-between align-items-center'>\n";
    echo "        <h4 class='card-title'>" . _("Values By Tags") . "</h4>\n";
    echo "    </div>\n";
    echo "    <div class='card-body' style='position: relative;'>\n";
    echo "        <div id='multi-radial-chart'><div id='tagValues' class='apexcharts-canvas  apexcharts-theme-light'><div class='apexcharts-legend'></div></div></div>\n";
    echo "</div>\n";
    echo "</div>\n";


    echo "</div>\n";
    echo "</div>\n";

    echo "</section>\n";


}

function system_dashboard()
{
    global $path_to_root, $Ajax;


    $dash_js = "

        $('.content-body').block({
            message: '<div class=\"spinner-grow semibold\"></div>',
            overlayCSS: {
                backgroundColor: '#f2f4f4',
                opacity: 1,
                cursor: 'wait'
            },
            css: {
                border: 0,
                padding: 0,
                color: '#c9d8f2',
                backgroundColor: 'transparent'
            }
        });

    var primary = '#5A8DEE';
    var danger = '#FF5B5C';
    var warning = '#FDAC41';
    var info = '#00CFDD';
    var secondary = '#828D99';
    var secondary_light = '#e7edf3';
    var light_primary = \"#E2ECFF\";


    function getSystemData() {
        $.ajax({
            type: 'POST',
            url: '$path_to_root/themes/default/dashboard_data.php',
            cache: false, 
            timeout:90000,
            data: {type:'system', user:'" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->username : '') . "', company:" . ($_SESSION['wa_current_user']->logged ? $_SESSION['wa_current_user']->company : -1) . "},
            success: function( data, textStatus, jQxhr ){
                let resp = $.parseJSON(data);
                $('#userCount').text(resp.user_count);
                $('#roleCount').text(resp.role_count);
                $('#fiscalYear').text(resp.year_id);
                $('#dataUsed').text(resp.data_used);
                $('#topSuppliersListSys').empty();
                    $.each(resp.top_supp, function(key,value) {
                    $('#topSuppliersListSys').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.suppliername+'</p><small class=\'text-info\'>'+value.supp_ref+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem; min-width:100px;\'>'+value.total+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
                $('#topCustomerListSys').empty();
                $.each(resp.top_cust, function(key,value) {
                  $('#topCustomerListSys').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.name+'</p><small class=\'text-info\'>'+value.debtor_ref+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem; min-width:100px;\'>'+value.total+'</h7></div><hr class=\'hr-1 m-0\'>');
                }); 
                $('#topManuItemListSys').empty();
                $.each(resp.top_items, function(key,value) {
                  $('#topManuItemListSys').append('<div class=\'d-flex justify-content-between align-items-center\' style=\'padding-bottom:5px\'><div class=\'sales-item-name\'><p class=\'mb-0\' style=\'font-size: 0.85rem;\'>'+value.description+'</p><small class=\'text-info\'>Cost : '+value.total+'</small></div><h7 class=\'badge badge-pill badge-glow badge-primary mb-0\' style=\'font-size: 0.7rem;min-width: 120px;\'>'+value.qty+'</h7></div><hr class=\'hr-1 m-0\'>');
                });
                $('.content-body').unblock();
            },
            error: function( jqXhr, textStatus, errorThrown ){
                $('.content-body').unblock();
            }
        })
    }

  $(document).ready(function() {
       getSystemData();
      });
	";

    if (in_ajax()) {
        $Ajax->addScript(true, $dash_js);
    } else {
        add_js_source($dash_js);
    }


    echo "<section class='m-2'>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-4 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "        <div class='row '>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-group font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Users") . "</div>\n";
    echo "                                                <h5 id='userCount' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bxs-user-detail font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Roles") . "</div>\n";
    echo "                                                <h5 id='roleCount'  class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";


    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-history font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("History") . "</div>\n";
    echo "                                                <h5 id='fiscalYear' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "                                    <div class='col-sm-6 col-12 dashboard-users-success'>\n";
    echo "                                        <div class='card text-center'>\n";
    echo "                                            <div class='card-body py-1'>\n";
    echo "                                                <div class='badge-circle badge-circle-lg badge-circle-light-primary mx-auto mb-50'>\n";
    echo "                                                    <i class='bx bx-data font-medium-5'></i>\n";
    echo "                                                </div>\n";
    echo "                                                <div class='text-muted line-ellipsis'>" . _("Mb Data") . "</div>\n";
    echo "                                                <h5 id='dataUsed' class='mb-0'>&nbsp;</h5>\n";
    echo "                                            </div>\n";
    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "        </div>\n";

    echo "    </div>\n";

    echo "    <div class='col-xl-8 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "                                    <div class='card mb-2' style='max-height: 310px'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Suppliers") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topSuppliersListSys' class='card-body pb-1 ' style='max-height: 250px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                    </div>\n";

    echo "    </div>\n";

    echo "    </div>\n";

    echo "<div class='row'>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "                                    <div class='card mb-2'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Customers") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topCustomerListSys' class='card-body pb-1 ' style='max-height: 300px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                     </div>\n";

    echo "    </div>\n";

    echo "    <div class='col-xl-6 col-12 align-self-stretch'  style='display:grid;'>\n";

    echo "                                    <div class='card mb-2'>\n";
    echo "                                        <div class='card-header pb-50'>\n";
    echo "                                            <h4 class='card-title'>" . _("Top Customers") . "</h4>\n";
    echo "                                        </div>\n";
    echo "                                        <div id='topManuItemListSys' class='card-body pb-1 ' style='max-height: 300px;overflow-y: auto'>\n";

    echo "                                        </div>\n";
    echo "                                     </div>\n";

    echo "    </div>\n";

    echo "    </div>\n";

    echo "</section>\n";


}


