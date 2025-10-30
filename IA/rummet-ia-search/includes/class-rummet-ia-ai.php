<?php
if (!defined('ABSPATH')) exit;

class RUMMET_IA_AI {
    public static function init(){}

    public static function parse($user_query) {
        $api_key = rummet_ia_get_option('api_key','');
        if ($api_key) {
            $json = self::call_openai($user_query, $api_key, rummet_ia_get_option('model','gpt-4o-mini'));
            if ($json) return $json;
        }
        return self::fallback_parse($user_query);
    }

    protected static function call_openai($q, $api_key, $model) {
        $system = 'Eres un parser de consultas inmobiliarias para el tema Houzez. Devuelve ÚNICAMENTE un JSON válido con los campos (si aplican), sin texto adicional:
{
  "status": ["comprar"|"rentar"|"vendido"],
  "type": ["departamento","casa","casa-en-condominio","terreno-lote","oficina","oficinas","local-comercial","nave-industrial","bodega","edificio","escuela","hospital","hotel","rancho"],
  "states": ["ciudad-de-mexico"],
  "location": ["alvaro-obregon"],
  "label": ["habitacional"],
  "bedrooms": 3,
  "bathrooms": 2,
  "min_price": 500000,
  "max_price": 5000000,
  "min_area": 100,
  "max_area": 300,
  "keyword": "Azcapotzalco"
}
Reglas:
- Si usuario dice “venta”, usa "comprar".
- Acepta sinónimos: depa/depto/piso→"departamento"; nave→"nave-industrial"; terreno/lote→"terreno-lote"; oficina/oficinas→"oficina" u "oficinas".
- Si no menciona campo, omítelo.
- No incluyas comentarios ni explicación: SOLO el JSON.';

        $body = [
            'model' => $model ?: 'gpt-4o-mini',
            'messages' => [
                ['role'=>'system','content'=>$system],
                ['role'=>'user','content'=>$q],
            ],
            'temperature' => 0.1,
        ];

        $resp = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Content-Type'=>'application/json',
                'Authorization'=>'Bearer '.$api_key
            ],
            'body' => wp_json_encode($body),
            'timeout' => 20,
        ]);

        if (is_wp_error($resp)) return null;
        $data = json_decode(wp_remote_retrieve_body($resp), true);
        if (!$data || empty($data['choices'][0]['message']['content'])) return null;

        $raw = trim($data['choices'][0]['message']['content']);
        $json = json_decode($raw, true);
        return is_array($json) ? $json : null;
    }

    protected static function fallback_parse($q) {
        $out = [];

        if (preg_match('/(venta|comprar|vendo)/i', $q)) $out['status'][] = 'comprar';
        if (preg_match('/(renta|alquiler|alquilo)/i', $q)) $out['status'][] = 'rentar';
        if (preg_match('/vendid[oa]/i', $q)) $out['status'][] = 'vendido';

        $map = [
            'departamento'=>['departamento','depa','depto','piso'],
            'casa'=>['casa','casita'],
            'casa-en-condominio'=>['condominio','casa en condominio'],
            'terreno-lote'=>['terreno','lote','solar'],
            'nave-industrial'=>['nave'],
            'local-comercial'=>['local','comercial'],
            'oficina'=>['oficina'],
            'oficinas'=>['oficinas'],
            'bodega'=>['bodega'],
            'edificio'=>['edificio'],
            'escuela'=>['escuela','colegio'],
            'hospital'=>['hospital','clinica'],
            'hotel'=>['hotel'],
            'rancho'=>['rancho','hacienda']
        ];
        foreach ($map as $slug=>$syns) {
            foreach ($syns as $s) if (preg_match('/\b'.preg_quote($s,'/').'\b/i',$q)) $out['type'][] = $slug;
        }

        if (preg_match('/(\d+)\s*(rec[aá]maras|habitaciones|rooms?)/i',$q,$m)) $out['bedrooms']=(int)$m[1];
        if (preg_match('/(\d+)\s*bañ(?:os|o)|bañ(?:os|o)\s*(\d+)/iu',$q,$m)) {
            $n1 = isset($m[1]) ? (int)$m[1] : 0;
            $n2 = isset($m[2]) ? (int)$m[2] : 0;
            $out['bathrooms'] = max($n1,$n2);
        }

        if (preg_match('/(hasta|max(?:imo)?)\s*\$?\s*([\d\.,]+)/i',$q,$m)) $out['max_price'] = (int)preg_replace('/[^\d]/','',$m[2]);
        if (preg_match('/(desde|min(?:imo)?)\s*\$?\s*([\d\.,]+)/i',$q,$m)) $out['min_price'] = (int)preg_replace('/[^\d]/','',$m[2]);

        if (preg_match('/(mín|minimo|desde)\s*(\d+)\s*m2/i',$q,$m)) $out['min_area']=(int)$m[2];
        if (preg_match('/(máx|maximo|hasta)\s*(\d+)\s*m2/i',$q,$m)) $out['max_area']=(int)$m[2];

        if (preg_match('/en\s+([a-záéíóúñ\- ]{3,})$/iu',$q,$m)) $out['keyword']=trim($m[1]);

        return $out ?: null;
    }
}
