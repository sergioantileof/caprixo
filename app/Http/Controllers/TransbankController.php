<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\PedidoEncabezado;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Transbank\Webpay\Options;
use Transbank\Webpay\WebpayPlus\Transaction;

class TransbankController extends Controller
{
    
    private $apiKey = "57bda828-d996-4583-8889-3048c216d74c";
    private $commerceCode = "597053101611";// Producción: 597053101611

    public function redireccionar(int $pedidoId, int $pagoId)
    {

        $pedido = PedidoEncabezado::with(['estado', 'user', 'user.direcciones', 'pedidoProductos'])->where("id", "=", $pedidoId)->first();
        $pago = Pago::with(['estado', 'user'])->where("id", "=", $pagoId)->first();

        $option = new Options($this->apiKey, $this->commerceCode, Options::ENVIRONMENT_PRODUCTION);
        $transaction = new Transaction($option);
        
        $buy_order = "CX-" . Str::padLeft($pago->id, 6, "0");
        $session_id = $pedidoId.'_'.$pagoId.'_'.date('YmdHis');
        $amount = $pedido->total;
        $return_url = route('transbank.respuesta', [$pedidoId, $pagoId]);

        //$transaction = Transaction::buildForIntegration($this->apiKey, $this->commerceCode);
        $response = $transaction->create($buy_order, $session_id, $amount, $return_url);
        $token = $response->getToken();
        $urlWebpay = $response->getUrl();

        echo '<form method="post" id="formSuscripcion" action="'.$urlWebpay.'">';
        echo '<input type="hidden" name="TBK_TOKEN" value="'.$token.'" />';
        echo '<input type="submit" value="Ir a pagar" />';
        echo '</form>';
        echo '<script>';
        echo 'document.forms["formSuscripcion"].submit()';
        echo '</script>';

    }

    public function respuesta(int $pedidoId, int $pagoId, Request $request)
    {
        
        $getResponseCode = NULL;
        $TBK_TOKEN = $request->input('TBK_TOKEN');
        $tbk_token = $request->input('token_ws');

        if(!empty($tbk_token))
        {
            
            $option = new Options($this->apiKey, $this->commerceCode, Options::ENVIRONMENT_PRODUCTION);
            $transaction = new Transaction($option);
            $response = $transaction->commit($tbk_token);

            // $getVci = $response->getVci();
            $getAmount = $response->getAmount();
            $getStatus = $response->getStatus();
            // $getBuyOrder = $response->getBuyOrder();
            // $getSessionId = $response->getSessionId();
            // $getCardDetail = $response->getCardDetail();
            $getCardNumber = $response->getCardNumber(); // Solo en SDK 2.x
            // $getAccountingDate = $response->getAccountingDate();
            // $getTransactionDate = $response->getTransactionDate();
            $getAuthorizationCode = $response->getAuthorizationCode();
            $getPaymentTypeCode = $response->getPaymentTypeCode();
            $getResponseCode = $response->getResponseCode();
            // $getInstallmentsAmount = $response->getInstallmentsAmount();
            // $getInstallmentsNumber = $response->getInstallmentsNumber();
            // $getBalance = $response->getBalance();
            $isApproved = $response->isApproved();

            $estadoId = ($isApproved === true) ? 8 : 9;

            Pago::where("id", "=", $pagoId)
                ->update([
                    "token" => $tbk_token,
                    "tarjeta" => $getCardNumber,
                    "fecha_autorizacion" => NOW(),
                    "codigo_autorizacion" => $getAuthorizationCode,
                    "tipo_pago" => $getPaymentTypeCode,
                    "codigo_respuesta" => $getResponseCode,
                    "estado_id" => $estadoId,
                    "updated_at" => NOW(),
                ]);  

        }elseif(!empty($TBK_TOKEN)){

            $estadoId = 10;//anulado
            $getResponseCode = -1;

            $TBK_ID_SESION = $request->input('TBK_ID_SESION');
            $TBK_ORDEN_COMRA = $request->input('TBK_ORDEN_COMRA');

            Pago::where("id", "=", $pagoId)
                ->update([
                    "token" => $TBK_TOKEN.';'.$TBK_ID_SESION.';'.$TBK_ORDEN_COMRA,
                    "fecha_autorizacion" => NOW(),
                    "codigo_respuesta" => $getResponseCode,
                    "estado_id" => $estadoId,
                    "updated_at" => NOW(),
                ]);       

        }

        return redirect()->route('comprobante.pago', [$pedidoId, $pagoId]);

    }

}
