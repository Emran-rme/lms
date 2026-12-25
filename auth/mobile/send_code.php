<?php
header('Access-Control-Allow-Origin: *');

if (!file_exists(__DIR__ . '/../../config.php')) {
    header('Location: install.php');
    die;
}

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../user/lib.php');

function random_password()
{
    $alphabet = '0123456789';
    $pass = array();
    $alphaLength = strlen($alphabet) - 1;
    for ($i = 0; $i < 6; $i++) {
        $n = rand(0, $alphaLength);
        $pass[] = $alphabet[$n];
    }
    return implode($pass);
}

function send_sms($mobile, $password, $sms_parameters)
{
    $borka_api_key = $sms_parameters['borka_api_key'];

    try {
        $data= [];
        $data['mobiles']=$mobile;
        $data['message']=get_string('dear_user_verification_code_is', 'auth_mobile',$password);        
        $ch = curl_init();
        curl_setopt($ch,CURLOPT_URL,$sms_parameters['borka_url']);
        curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($data));
        curl_setopt($ch,CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'token: ' . $borka_api_key,
            'content-type: application/json'

        ));
        $response=curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $http_code == 200;
    } catch (coding_exception $e) {
        return false;
    }
}

function get_sms_parameters()
{
    try {
        $sms_parameters['borka_url'] = get_config('auth_mobile', 'borka_url');
        $sms_parameters['borka_api_key'] = get_config('auth_mobile', 'borka_api_key');
        if (empty($sms_parameters['borka_api_key']) || empty($sms_parameters['borka_url'])) {
            print json_encode(['status' => 'setup auth_mobile plugin before use it.', 'code' => '5']);
            die();
        }
        return $sms_parameters;
    } catch (dml_exception $e) {
        print json_encode(['status' => 'database operation failed', 'code' => '2']);
        die();
    }
}

function pre_registration($DB, $sms_parameters)
{
    if (!$sms_parameters)
        return false;
    try {
        $username = required_param('username', PARAM_USERNAME);
        $password = random_password();

        if ($DB->get_record('user', array('username' => $username))) {
            print json_encode(['status' => 'user exist', 'code' => '11']);
            die();
        }

        if ($record = $DB->get_record('mobile_registration', array('mobile' => $username))) {
            $record->temp_password = $password;
            if ($DB->update_record('mobile_registration', $record)) {
                if (send_sms($username, $password, $sms_parameters)) {
                    return true;
                }
            }
        } else {
            $record = new stdClass();
            $record->mobile = $username;
            $record->temp_password = $password;
            if ($DB->insert_record('mobile_registration', $record)) {
                if (send_sms($username, $password, $sms_parameters)) {
                    return true;
                }
            }
        }
    } catch (coding_exception $e) {
        print json_encode(['status' => 'username is required', 'code' => '1']);
    } catch (moodle_exception $e) {
        print json_encode(['status' => 'database error', 'code' => '6']);
    }
    return false;
}

function forgot_password($DB, $sms_parameters)
{
    if (!$sms_parameters)
        return false;
    try {
        $username = required_param('username', PARAM_USERNAME);
        $password = random_password();

        if (!$DB->get_record('user', array('username' => $username))) {
            print json_encode(['status' => 'user does not exist', 'code' => '11']);
            die();
        }

        if ($record = $DB->get_record('mobile_registration', array('mobile' => $username))) {
            $record->temp_password = $password;
            if ($DB->update_record('mobile_registration', $record)) {
                if (send_sms($username, $password, $sms_parameters)) {
                    return true;
                }
            }
        } else {
            $record = new stdClass();
            $record->mobile = $username;
            $record->temp_password = $password;
            if ($DB->insert_record('mobile_registration', $record)) {
                if (send_sms($username, $password, $sms_parameters)) {
                    return true;
                }
            }
        }
    } catch (coding_exception $e) {
        print json_encode(['status' => 'username is required', 'code' => '1']);
    } catch (moodle_exception $e) {
        print json_encode(['status' => 'database error', 'code' => '6']);
    }
    return false;
}

if ($_GET['function'] == 'pre_registration') {
    if (pre_registration($DB, get_sms_parameters()))
        print json_encode(['status' => 'sent', 'code' => '0']);
    else
        print json_encode(['status' => 'not-sent', 'code' => '12']);
} else if ($_GET['function'] == 'forgot_password') {
    if (forgot_password($DB, get_sms_parameters()))
        print json_encode(['status' => 'sent', 'code' => '0']);
    else
        print json_encode(['status' => 'not-sent', 'code' => '12']);
}
