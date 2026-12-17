<?php $c=curl_init("https://api.fonnte.com/send");curl_setopt($c,CURLOPT_RETURNTRANSFER,1);curl_exec($c);echo curl_errno($c)===0 ? "SSL OK" : curl_error($c);
