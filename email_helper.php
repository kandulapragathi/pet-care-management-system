<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/PHPMailer/src/Exception.php";
require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
require_once __DIR__ . "/PHPMailer/src/SMTP.php";


function createPetCareMailer()
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();

    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;

    // USE THE SAME DETAILS THAT WORKED IN test_email.php
    $mail->Username = "kandulapragathi6@gmail.com";
    $mail->Password = "krhkrvrimgasghsu";

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->CharSet = "UTF-8";

    $mail->SMTPDebug = 0;

    $mail->setFrom(
        $mail->Username,
        "Pet Care Service Platform"
    );

    return $mail;
}


/*
|--------------------------------------------------------------------------
| Appointment Email
|--------------------------------------------------------------------------
*/

function sendAppointmentEmail(
    $email,
    $name,
    $pet_name,
    $service_name,
    $appointment_date,
    $appointment_time,
    $amount,
    $appointment_id
) {
    try {

        $mail = createPetCareMailer();

        $mail->addAddress($email, $name);

        $mail->isHTML(true);

        $mail->Subject = "Pet Care Appointment Confirmation";

        $mail->Body = "
        <div style='font-family:Arial,sans-serif;'>

            <h2 style='color:#e8759a;'>
                🐾 Pet Care Appointment Confirmation
            </h2>

            <p>
                Hello <strong>" . htmlspecialchars($name) . "</strong>,
            </p>

            <p>
                Your appointment has been successfully booked.
            </p>

            <hr>

            <p>
                <strong>Appointment ID:</strong> #$appointment_id<br>
                <strong>Pet:</strong> " . htmlspecialchars($pet_name) . "<br>
                <strong>Service:</strong> " . htmlspecialchars($service_name) . "<br>
                <strong>Date:</strong> " . htmlspecialchars($appointment_date) . "<br>
                <strong>Time:</strong> " . htmlspecialchars($appointment_time) . "<br>
                <strong>Amount:</strong> ₹" . number_format((float)$amount, 2) . "
            </p>

            <p>
                <strong>Status:</strong> Pending Payment
            </p>

        </div>
        ";

        $mail->AltBody =
            "Pet Care Appointment Confirmation\n\n" .
            "Appointment ID: #$appointment_id\n" .
            "Pet: $pet_name\n" .
            "Service: $service_name\n" .
            "Date: $appointment_date\n" .
            "Time: $appointment_time\n" .
            "Amount: ₹" . number_format((float)$amount, 2) . "\n" .
            "Status: Pending Payment";

        $mail->send();

        return true;

    } catch (Exception $e) {

        return false;
    }
}


/*
|--------------------------------------------------------------------------
| Payment Success Email
|--------------------------------------------------------------------------
*/

function sendPaymentSuccessEmail(
    $email,
    $name,
    $appointment_id,
    $payment_id,
    $pet_name,
    $service_name,
    $appointment_date,
    $appointment_time,
    $payment_method,
    $amount
) {
    try {

        $mail = createPetCareMailer();

        $mail->addAddress($email, $name);

        $mail->isHTML(true);

        $mail->Subject = "Payment Successful - Pet Care Appointment";

        $mail->Body = "
        <div style='
            font-family:Arial,sans-serif;
            max-width:650px;
            margin:auto;
            padding:20px;
        '>

            <div style='
                background:#e8759a;
                color:white;
                padding:20px;
                border-radius:12px;
                text-align:center;
            '>

                <h2>✅ Payment Successful</h2>

                <p>Pet Care Service Platform</p>

            </div>

            <div style='padding:20px;'>

                <p>
                    Hello <strong>" . htmlspecialchars($name) . "</strong>,
                </p>

                <p>
                    Your appointment payment was successfully completed.
                </p>

                <table
                    cellpadding='10'
                    cellspacing='0'
                    width='100%'
                    style='border-collapse:collapse;'
                >

                    <tr>
                        <td><strong>Appointment ID</strong></td>
                        <td>#$appointment_id</td>
                    </tr>

                    <tr>
                        <td><strong>Payment ID</strong></td>
                        <td>" . htmlspecialchars($payment_id) . "</td>
                    </tr>

                    <tr>
                        <td><strong>Pet</strong></td>
                        <td>" . htmlspecialchars($pet_name) . "</td>
                    </tr>

                    <tr>
                        <td><strong>Service</strong></td>
                        <td>" . htmlspecialchars($service_name) . "</td>
                    </tr>

                    <tr>
                        <td><strong>Date</strong></td>
                        <td>" . htmlspecialchars($appointment_date) . "</td>
                    </tr>

                    <tr>
                        <td><strong>Time</strong></td>
                        <td>" . htmlspecialchars($appointment_time) . "</td>
                    </tr>

                    <tr>
                        <td><strong>Payment Method</strong></td>
                        <td>" . htmlspecialchars($payment_method) . "</td>
                    </tr>

                    <tr>
                        <td><strong>Amount Paid</strong></td>
                        <td>
                            ₹" . number_format((float)$amount, 2) . "
                        </td>
                    </tr>

                    <tr>
                        <td><strong>Status</strong></td>
                        <td style='color:green;'>
                            <strong>SUCCESS</strong>
                        </td>
                    </tr>

                </table>

                <p>
                    Your appointment is now confirmed. 🐾
                </p>

                <p>
                    Thank you for using Pet Care Service Platform.
                </p>

            </div>

        </div>
        ";

        $mail->AltBody =
            "Payment Successful\n\n" .
            "Appointment ID: #$appointment_id\n" .
            "Payment ID: $payment_id\n" .
            "Pet: $pet_name\n" .
            "Service: $service_name\n" .
            "Date: $appointment_date\n" .
            "Time: $appointment_time\n" .
            "Payment Method: $payment_method\n" .
            "Amount Paid: ₹" . number_format((float)$amount, 2) . "\n" .
            "Status: SUCCESS";

        $mail->send();

        return true;

    } catch (Exception $e) {

        // Store the actual error temporarily
        $GLOBALS["payment_email_error"] = $e->getMessage();

        return false;
    }
}
?>