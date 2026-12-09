<?php
require_once __DIR__ . '/../../app/controladores/MercadoPagoController.php';
require_once __DIR__ . '/../fixtures/BuscadorFixture.php';
require_once __DIR__ . '/../../utilidades/TestUtils.php';

function mercadoPagoPruebaOficialTest(PDO $pdo): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $original = [$_SESSION, $_GET, $_POST, $_SERVER, http_response_code()];
    $pdo->beginTransaction();
    $throws = static function (Closure $f, string $message): void {
        try { $f(); } catch (InvalidArgumentException | RuntimeException $e) { TestUtils::comprobar(true, $message); return; }
        throw new LogicException('Debía rechazar: '.$message);
    };
    try {
        $_SESSION=[];
        $fixture=crearFixtureBuscador($pdo);
        $repo=new MercadoPagoRepository($pdo);
        $camp=$repo->campana($fixture['mesa']);$owner=(int)$camp['owner_id'];
        $key=base64_encode(random_bytes(32));$crypto=new MercadoPagoSeguridad($key);
        $repo->guardarCuenta($owner,['mp_usuario'=>'123456789','produccion'=>false,
            'access_cifrado'=>$crypto->cifrar('oauth-ficticio'),'refresh_cifrado'=>$crypto->cifrar('refresh-ficticio'),
            'vence_en'=>time()+3600,'scope'=>'read write offline_access']);
        $config=['habilitado'=>true,'client_id'=>'123456','client_secret'=>'no-real','url_publica'=>'https://ejemplo.test',
            'clave_cifrado'=>$key,'webhook_secret'=>'firma-ficticia','produccion'=>false,'modo_cobro'=>'prueba_oficial',
            'prueba_access_cifrado'=>$crypto->cifrar('oficial-ficticio'),'prueba_receptor'=>'123456789','prueba_application_id'=>'654321'];
        $calls=[];$orders=[];$identity=['id'=>'123456789','site_id'=>'MLA','tags'=>['test_user']];$apiError=null;$badApp=false;
        $client=new MercadoPagoCliente(static function($method,$path,$data,$token,$idem)use(&$calls,&$orders,&$identity,&$apiError,&$badApp):array{
            $calls[]=compact('method','path','data','token','idem');
            if($path==='/users/me')return $identity;
            if($apiError)throw $apiError;
            if($method==='POST'){
                $id='ORDTSTDEMO'.(count($orders)+1);
                return $orders[$id]=['id'=>$id,'checkout_url'=>'https://www.mercadopago.com.ar/checkout/v1/redirect?order_id='.$id,
                    'external_reference'=>$data['external_reference'],'user_id'=>'123456789','currency'=>'ARS','type'=>'online','processing_mode'=>'manual',
                    'total_amount'=>$data['total_amount'],'total_paid_amount'=>'0.00','status'=>'created','status_detail'=>'created','version'=>1,
                    'integration_data'=>['application_id'=>$token==='oficial-ficticio'?'654321':'123456']];
            }
            $o=$orders[basename($path)];
            if($badApp)$o['integration_data']['application_id']='999999';
            return $o;
        });
        $service=new MercadoPagoServicio($repo,$client,$config);
        $newPayment=static function(MercadoPagoServicio $s,?string $ref=null)use($owner,$fixture):array{
            $ref??=MercadoPagoSeguridad::uuid();
            return [$ref,$s->crearPago($owner,'test_payer_123@testuser.com',$fixture['mesa'],'5300',$ref)];
        };
        $before=(string)$pdo->query('SELECT logrado FROM camp WHERE id='.$fixture['mesa'])->fetchColumn();
        [$ref,$url]=$newPayment($service);$payment=$repo->pago($ref);$id=$payment['order_id'];
        TestUtils::comprobar($payment['origen_credencial']==='prueba_oficial'&&$payment['mp_aplicacion']==='654321'&&$payment['mp_receptor']==='123456789',
            'La demo persiste su credencial, aplicación y receptor por aporte.');
        $post=array_values(array_filter($calls,static fn($c)=>$c['method']==='POST'))[0];
        TestUtils::comprobar($post['token']==='oficial-ficticio'&&!isset($post['data']['payer'])&&$post['data']['capture_mode']==='automatic_async'
            &&str_contains($post['data']['config']['online']['success_url'],'ruta=pago_resultado')&&$post['idem']===$ref,
            'La demo usa la credencial oficial y conserva idempotencia y retorno a la campaña.');
        TestUtils::comprobar(!str_contains(serialize($payment),'oficial-ficticio')&&$payment['acreditado']==='0.00',
            'Crear el checkout no guarda el token en el aporte ni acredita dinero.');
        $orders[$id]=array_replace($orders[$id],['status'=>'processed','status_detail'=>'accredited','total_paid_amount'=>'5300.00','version'=>2]);
        $service->sincronizar($ref);$service->sincronizar($ref);
        $after=(string)$pdo->query('SELECT logrado FROM camp WHERE id='.$fixture['mesa'])->fetchColumn();
        $paid=$repo->pago($ref);
        TestUtils::comprobar($paid['estado']==='processed'&&$paid['acreditado']==='5300.00'&&$paid['id_donacion']!==null
            &&MercadoPagoSeguridad::centavos($after)-MercadoPagoSeguridad::centavos($before)===530000,
            'El pago oficial confirmado se suma a la campaña una sola vez.');
        $history=array_values(array_filter($repo->historial($owner),static fn($r)=>($r['referencia']??null)===$ref));
        TestUtils::comprobar(count($history)===1,'El aporte confirmado de la demo aparece una sola vez en el historial.');
        $oauthConfig=array_replace($config,['modo_cobro'=>'oauth']);
        (new MercadoPagoServicio($repo,$client,$oauthConfig))->sincronizar($ref);
        TestUtils::comprobar($calls[array_key_last($calls)]['token']==='oficial-ficticio',
            'Una orden de demo conserva su credencial aunque cambie el modo de nuevos cobros.');
        [$oldRef]=$newPayment(new MercadoPagoServicio($repo,$client,$oauthConfig));
        $service->sincronizar($oldRef);
        TestUtils::comprobar($calls[array_key_last($calls)]['token']==='oauth-ficticio'&&$repo->pago($oldRef)['origen_credencial']==='oauth',
            'Activar la demo no cambia la credencial de las órdenes OAuth existentes.');
        $throws(static fn()=>$newPayment(new MercadoPagoServicio($repo,$client,$oauthConfig),$ref),
            'Un reintento no cambia el contexto de una referencia ya usada.');
        $badApp=true;
        $throws(static fn()=>$service->sincronizar($ref),'La demo rechaza una order de otro contexto de aplicación.');
        $badApp=false;
        $apiError=new MercadoPagoErrorApi(401);
        $throws(static fn()=>$newPayment($service),'Un fallo de la credencial oficial interrumpe el cobro.');
        TestUtils::comprobar(!(bool)$repo->cuenta($owner)['requiere_reautorizar']&&$crypto->descifrar($repo->cuenta($owner)['access_cifrado'])==='oauth-ficticio',
            'La credencial fija no revoca ni reemplaza el OAuth del creador.');
        $apiError=null;
        foreach ([array_replace($identity,['tags'=>[]]),array_replace($identity,['site_id'=>'MLB']),array_replace($identity,['id'=>'999999'])] as $wrong) {
            $identity=$wrong;$count=count($orders);
            $throws(static fn()=>$newPayment(new MercadoPagoServicio($repo,$client,$config)), 'La demo bloquea vendedores reales, otro país o una identidad distinta.');
            TestUtils::comprobar(count($orders)===$count,'El vendedor inválido se rechaza antes de crear la order.');
            $identity=['id'=>'123456789','site_id'=>'MLA','tags'=>['test_user']];
        }
        $callsBefore=count($calls);
        $throws(static fn()=>$newPayment(new MercadoPagoServicio($repo,$client,array_replace($config,['produccion'=>true]))),
            'El modo de credencial oficial se bloquea en producción.');
        TestUtils::comprobar(count($calls)===$callsBefore,'El bloqueo de producción sucede antes de cualquier llamada remota.');
        $throws(static fn()=>$newPayment(new MercadoPagoServicio($repo,$client,array_replace($config,['prueba_receptor'=>'999999']))),
            'No se redirigen campañas de otro vendedor a la cuenta fija de la demo.');
        $requestId='notificacion-demo';$ts='1742505638683';
        $_GET=['data_id'=>$id];$_SERVER['HTTP_X_REQUEST_ID']=$requestId;
        $_SERVER['HTTP_X_SIGNATURE']='ts='.$ts.',v1='.hash_hmac('sha256','id:'.strtolower($id).';request-id:'.$requestId.';ts:'.$ts.';',$config['webhook_secret']);
        $controller=new MercadoPagoController($repo,$service,$config,new BaneoRepository($pdo));
        $body=['type'=>'order','user_id'=>'123456789','application_id'=>'654321','live_mode'=>false,'data'=>['id'=>$id]];
        ob_start();$controller->webhook(json_encode($body));ob_end_clean();
        TestUtils::comprobar(http_response_code()===200,'El webhook admite el contexto de aplicación persistido para la orden de demo.');
        $body['application_id']='123456';
        ob_start();$controller->webhook(json_encode($body));ob_end_clean();
        TestUtils::comprobar(http_response_code()===400,'El webhook rechaza otro contexto aunque coincida con la aplicación principal.');
    } finally {
        $pdo->rollBack();[$_SESSION,$_GET,$_POST,$_SERVER,$status]=$original;http_response_code($status?:200);
    }
}
