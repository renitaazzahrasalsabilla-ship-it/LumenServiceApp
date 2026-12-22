<?php

namespace App\Http\Controllers\Public;

use App\Models\Post;
use Illuminate\Http\Request;

class PostsController extends \App\Http\Controllers\Controller
{
    public function index(Request $request)
    {
        $posts = Post::with('user')->OrderBy("id", "DESC")->paginate(10)->toArray();

        // kalau client minta XML (header Accept: application/xml)
        if ($this->wantsXml($request)) {
            $xml = new \SimpleXMLElement('<posts/>');

            foreach ($posts["data"] as $post) {
                $item = $xml->addChild('post');
                $this->arrayToXml($post, $item);
            }

            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        // selain itu balas JSON seperti biasa
        $response = [
            "total_count" => $posts["total"],
            "limit" => $posts["per_page"],
            "pagination" => [
                "next_page" => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data" => $posts["data"],
        ];

        return response()->json($response, 200);
    }

    public function show($postID)
    {
        $post = Post::with([
            'user' => function ($query) {
                // field id harus disertakan agar relasi profile dapat terhubung
                $query->select('id', 'name');
            },
            'user.profile',
            'comments.user'
        ])->find($postID);

        if (!$post) {
            return response()->json([
                'message' => 'Post not found'
            ], 404);
        }

        return response()->json($post, 200);
    }

    public function create(Request $request)
    {
        // baca data: kalau Content-Type XML, isi body di-parse dari XML
        $contentType = strtolower((string) $request->header('Content-Type'));

        if (strpos($contentType, 'xml') !== false) {
            libxml_use_internal_errors(true);
            $parsed = simplexml_load_string($request->getContent(), 'SimpleXMLElement', LIBXML_NONET);

            if ($parsed === false) {
                return $this->respond($request, ['message' => 'Invalid XML'], 400, 'error');
            }

            $input = json_decode(json_encode($parsed), true);
        } else {
            $input = $request->all();
        }

        $validationRules = [
            'title' => 'required|min:5',
            'content' => 'required|min:10',
            'status' => 'required|in:draft,published',
            'user_id' => 'required|exists:users,id'
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return $this->respond($request, $validator->errors()->toArray(), 400, 'errors');
        }

        $post = Post::create($input);

        return $this->respond($request, $post->toArray(), 200, 'post');
    }
        /**
     * Cek apakah client minta balasan XML (lewat header Accept)
     */
    private function wantsXml(Request $request)
    {
        $accept = strtolower((string) $request->header('Accept'));
        $first = trim(explode(';', explode(',', $accept)[0])[0]);

        return $first === 'application/xml' || $first === 'text/xml';
    }

    /**
     * Ubah array menjadi elemen XML
     */
    private function arrayToXml(array $data, \SimpleXMLElement $xml)
    {
        foreach ($data as $key => $value) {
            $name = is_numeric($key) ? 'item' : $key;

            if (is_array($value)) {
                $child = $xml->addChild($name);
                $this->arrayToXml($value, $child);
            } else {
                $xml->addChild($name, htmlspecialchars((string) $value));
            }
        }
    }

    /**
     * Balas dalam XML atau JSON, tergantung header Accept
     */
    private function respond(Request $request, array $data, $status, $rootName)
    {
        if ($this->wantsXml($request)) {
            $xml = new \SimpleXMLElement('<' . $rootName . '/>');
            $this->arrayToXml($data, $xml);

            return response($xml->asXML(), $status)->header('Content-Type', 'application/xml');
        }

        return response()->json($data, $status);
    }
}