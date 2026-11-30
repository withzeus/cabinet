<?php

declare(strict_types=1);

namespace App;

use App\Http\Response;

class View
{
    public function __construct(private string $directory)
    {
    }
    public function render(string $template, array $data = [], int $status = 200): Response
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->directory . '/' . $template . '.php';
        $content = ob_get_clean();
        ob_start();
        require $this->directory . '/layout.php';

        return new Response(ob_get_clean(), $status, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }
}
