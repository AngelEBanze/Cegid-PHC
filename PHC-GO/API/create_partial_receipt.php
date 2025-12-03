
<?php
	// Turn off all error reporting
	error_reporting(0);

	/*************************************************************
	*           		   Global Variables                      *
	*************************************************************/
	$urlBase = 'http://XXXXXXXXXXXXXXXX/phcws/';
	$usernameLogin = 'xxxxxxxxx';
	$passwordLogin = 'xxxxxxxxx';
	$appTypeLogin  = 'xxxxxxxxxxxx';
	$companyLogin  = ''; // optional

	//After click "Login in PHC GO" button
	if (!empty($_POST['makeLogin'])){

		echo "<h4>You are logged in Phc GO</h4><h2>Generate Partial Receipt</h2>";

		/*************************************************************
		 *		 Called webservice that make login in PHC GO      *
		 *************************************************************/
		$url = $urlBase."REST/UserLoginWS/userLoginCompany";

		// Create map with request parameters
		$params = array('userCode' => $usernameLogin,
						'password' => $passwordLogin,
						'applicationType' => $appTypeLogin,
						'company' => $companyLogin
						);

		// Build Http query using params
		$query = http_build_query ($params);

		//initial request with login data
		$ch = curl_init();

		//URL to save cookie "ASP.NET_SessionId"
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_USERAGENT,'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Ubuntu Chromium/32.0.1700.107 Chrome/32.0.1700.107 Safari/537.36');
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

		//Parameters passed to POST
		curl_setopt($ch, CURLOPT_POSTFIELDS, $query);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_COOKIESESSION, true);
		curl_setopt($ch, CURLOPT_COOKIEJAR, '');
		curl_setopt($ch, CURLOPT_COOKIEFILE, '');
		$response = curl_exec($ch);

		// send response as JSON
        $response = json_decode($response, true);

        // get new token for PHC GO
        $tokenHeader = array( 'Authorization' => 'Engine-Auth:'.$response['result'][0]['token'], 'Content-Type' => 'application/json' );

		if (curl_error($ch)) {
		} else if(empty($response)){
		} else if(isset($response['messages'][0]['messageCodeLocale'])){
			echo "Error in login. Please verify your username, password, applicationType and company." ;
		} else {
         
	########  Put here the required FTSTAMP invoice:
          $_SESSION['typeOfInvoice'] = "z202112101744514660065627";

			/************************************************************************
		 	*            Called webservice that obtain a copy for Invoice           *
		 	*************************************************************************/
			$url = $urlBase."REST/ReWS/getNewInstanceFromReference";

			// Create an array of objects ("key"+"value")

            $keyValueItem_1 = array(
                "key" => "origin",
                "value" => "ft"
            );
            // number "1" of Value is Receipt Serie type
            $keyValueItem_2 = array(
                "key" => "docid",
                "value" => '1'
            );

            $keyValueItem_3 = array(
                "key" => "ftcopy",
                "value" => true
            );

            $keyValueItem_4 = array(
                "key" => "originstamp",
                "value" => $_SESSION['typeOfInvoice']
            );

            $keyValueItem_5 = array(
                "key" => "destination",
                "value" => 'Re'
            );

            // create an array of arrays
            $params = array(
                    "parameters" => json_encode( array(
                        $keyValueItem_1,
                        $keyValueItem_2,
                        $keyValueItem_3,
                        $keyValueItem_4,
                        $keyValueItem_5
                    ))
            );

			// Build Http query using params

			$query = http_build_query ($params);

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $tokenHeader);
			curl_setopt($ch, CURLOPT_POST, false);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
            $response = curl_exec($ch);

			// send response as JSON
            $response = json_decode($response, true);

            

			if (curl_error($ch)) {
			} else if(empty($response)){
			} else if(isset($response['messages'][0]['messageCodeLocale'])){
				echo "Error: " . $response['messages'][0]['messageCodeLocale'] . "<br><br>";
			} else {

    ######## Update received Value
                $response['result'][0]['rls'][0]['erec'] = 10;
            
                $urlFt = $urlBase."REST/ReWS/actEntity";

                // Create map with request parameters
                $paramsFt =  array ('entity' => json_encode($response['result'][0]),
                                    'code' => 0,
                                    'newValue' => json_encode([]));
                // Build Http query using params
                $queryFt = http_build_query($paramsFt);

                curl_setopt($ch, CURLOPT_URL, $urlFt);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $tokenHeader);
                curl_setopt($ch, CURLOPT_POST, false);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $queryFt);

                $response = curl_exec($ch);
                // send response as JSON
                $response = json_decode($response, true);

                if (curl_error($ch)) {
                } else if(empty($response)){
                } else if(isset($response['messages'][0]['messageCodeLocale'])){
                    echo "Error: " . $response['messages'][0]['messageCodeLocale'] . "<br><br>";
                } else {
                   // print_r($response);

                    /*******************************************************************
                    *                Called webservice that save Receipt                *
                    ********************************************************************/
                    $url = $urlBase."REST/ReWS/Save";

                    // Create map with request parameters
                    $params =  array(  'itemVO' => json_encode($response['result'][0]),
                                        'runWarningRules' => 'false'
                                    );

                    // Build Http query using params
                    $query = http_build_query ($params);

                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, $tokenHeader);
                    curl_setopt($ch, CURLOPT_POST, false);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
                    $response = curl_exec($ch);
                    // send response as JSON
                    $response = json_decode($response, true);
                   //print_r($response);
                 
                    if (curl_error($ch)) {
                    } else if(isset($response['messages'][0]['messageCodeLocale'])){
                        echo "<h3>Error in creation of CN in PHC GO</h3>";
                    } else {
                            //Enable to sign Receipt
                        if($response['result'][0]['draftRecord'] == 1){
                            $_SESSION['restamp'] = $response['result'][0]['restamp'];

                            /*******************************************************************
                            *                 Called webservice that sign receipt             *
                            ********************************************************************/
                            $url = $urlBase."REST/ReWS/signDocument";

                            // Create map with request parameters
                            $params =  array ('restamp' => $response['result'][0]['restamp']);
                            // Build Http query using params
                            $query = http_build_query ($params);

                            curl_setopt($ch, CURLOPT_URL, $url);
                            curl_setopt($ch, CURLOPT_HTTPHEADER, $tokenHeader);
                            curl_setopt($ch, CURLOPT_POST, false);
                            curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
                            $response = curl_exec($ch);
                            // send response as JSON
                            $response = json_decode($response, true);

                            if (curl_error($ch)) {
                            } else if(empty($response)){
                            } else if(isset($response['messages'][0]['messageCodeLocale'])){
                                echo "Error: " . $response['messages'][0]['messageCodeLocale'] . "<br><br>";
                            } 
                        }
                        // This "echo" shows us the result
                        echo "<h3>" . $response['result'][0]['nmdoc'] . ", nº <u>" . $response['result'][0]['rno'] . " is inserted in PHC GO!</h3>";
                    }
            }
        }
    }

		/*******************************************************************
		*          Called webservice that makes logout of PHC GO         *
		********************************************************************/
		$url = $urlBase."REST/UserLoginWS/userLogout";
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, false);
		$response = curl_exec($ch);

	} else {
		echo "<h1>Conect to PHC GO</h1>";
		echo "<form method='post' action=''>";
		echo "<input type='submit' name='makeLogin' value='Login in PHC GO'>";
		echo "</form>";
	}
?>

