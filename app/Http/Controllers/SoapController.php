<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class SoapController extends Controller
{
    public function handle(Request $request): Response
    {
        $body = $request->getContent();

        if (empty($body)) {
            return response($this->soapFault('Client', 'Empty request body'), 400)
                ->header('Content-Type', 'text/xml');
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body);

        if (!$xml) {
            return response($this->soapFault('Client', 'Invalid XML'), 400)
                ->header('Content-Type', 'text/xml');
        }

        $xml->registerXPathNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
        $xml->registerXPathNamespace('tns', 'http://tile.expert/orders');

        $body = $xml->xpath('//soap:Body')[0] ?? null;

        if (!$body) {
            return response($this->soapFault('Client', 'Missing SOAP Body'), 400)
                ->header('Content-Type', 'text/xml');
        }

        $createOrder = $body->xpath('tns:CreateOrder')[0] ?? null;

        if ($createOrder) {
            return $this->createOrder($createOrder);
        }

        return response($this->soapFault('Client', 'Unknown operation'), 400)
            ->header('Content-Type', 'text/xml');
    }

    private function createOrder(\SimpleXMLElement $data): Response
    {
        $name     = (string) ($data->name ?? '');
        $email    = (string) ($data->email ?? '');
        $locale   = (string) ($data->locale ?? 'en');
        $currency = (string) ($data->currency ?? 'EUR');
        $measure  = (string) ($data->measure ?? 'm');
        $payType  = (int) ($data->pay_type ?? 0);

        if (empty($name)) {
            return response($this->soapFault('Client', 'Field "name" is required'), 422)
                ->header('Content-Type', 'text/xml');
        }

        $order = Order::create([
            'hash'        => md5(uniqid('', true)),
            'token'       => Str::random(64),
            'name'        => $name,
            'email'       => $email,
            'locale'      => $locale,
            'currency'    => $currency,
            'measure'     => $measure,
            'pay_type'    => $payType,
            'status'      => 1,
            'create_date' => now(),
        ]);

        $responseXml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://tile.expert/orders">
    <soap:Body>
        <tns:CreateOrderResponse>
            <tns:id>{$order->id}</tns:id>
            <tns:hash>{$order->hash}</tns:hash>
            <tns:status>created</tns:status>
        </tns:CreateOrderResponse>
    </soap:Body>
</soap:Envelope>
XML;

        return response($responseXml, 200)->header('Content-Type', 'text/xml');
    }

    private function soapFault(string $code, string $message): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
    <soap:Body>
        <soap:Fault>
            <faultcode>soap:{$code}</faultcode>
            <faultstring>{$message}</faultstring>
        </soap:Fault>
    </soap:Body>
</soap:Envelope>
XML;
    }

    public function wsdl(): Response
    {
        $wsdl = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<definitions xmlns="http://schemas.xmlsoap.org/wsdl/"
             xmlns:soap="http://schemas.xmlsoap.org/wsdl/soap/"
             xmlns:tns="http://tile.expert/orders"
             xmlns:xsd="http://www.w3.org/2001/XMLSchema"
             targetNamespace="http://tile.expert/orders"
             name="OrdersService">

    <types>
        <xsd:schema targetNamespace="http://tile.expert/orders">
            <xsd:element name="CreateOrder">
                <xsd:complexType>
                    <xsd:sequence>
                        <xsd:element name="name" type="xsd:string"/>
                        <xsd:element name="email" type="xsd:string" minOccurs="0"/>
                        <xsd:element name="locale" type="xsd:string" minOccurs="0"/>
                        <xsd:element name="currency" type="xsd:string" minOccurs="0"/>
                        <xsd:element name="measure" type="xsd:string" minOccurs="0"/>
                        <xsd:element name="pay_type" type="xsd:integer" minOccurs="0"/>
                    </xsd:sequence>
                </xsd:complexType>
            </xsd:element>
            <xsd:element name="CreateOrderResponse">
                <xsd:complexType>
                    <xsd:sequence>
                        <xsd:element name="id" type="xsd:integer"/>
                        <xsd:element name="hash" type="xsd:string"/>
                        <xsd:element name="status" type="xsd:string"/>
                    </xsd:sequence>
                </xsd:complexType>
            </xsd:element>
        </xsd:schema>
    </types>

    <message name="CreateOrderRequest">
        <part name="parameters" element="tns:CreateOrder"/>
    </message>
    <message name="CreateOrderResponse">
        <part name="parameters" element="tns:CreateOrderResponse"/>
    </message>

    <portType name="OrdersPortType">
        <operation name="CreateOrder">
            <input message="tns:CreateOrderRequest"/>
            <output message="tns:CreateOrderResponse"/>
        </operation>
    </portType>

    <binding name="OrdersBinding" type="tns:OrdersPortType">
        <soap:binding style="document" transport="http://schemas.xmlsoap.org/soap/http"/>
        <operation name="CreateOrder">
            <soap:operation soapAction="CreateOrder"/>
            <input><soap:body use="literal"/></input>
            <output><soap:body use="literal"/></output>
        </operation>
    </binding>

    <service name="OrdersService">
        <port name="OrdersPort" binding="tns:OrdersBinding">
            <soap:address location="http://localhost:8000/api/soap"/>
        </port>
    </service>
</definitions>
XML;

        return response($wsdl, 200)->header('Content-Type', 'text/xml');
    }
}
