<?php
// Development front door. Expose only pages and the stylesheet.
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$pages=['index','findJobs','searchJob','browseCompanies','searchCompany','companyDetails','jobDetails',
        'login','dashboard','action','reports','listing'];
if($path==='/'||$path==='/style.css'||in_array($path,array_map(fn($name)=>'/'.$name.'.php',$pages),true))return false;
http_response_code(404);echo 'Page not found.';
