<?php

namespace App\Support;

/**
 * Learning tool: ഒരു request-ൽ എന്തൊക്കെ സംഭവിച്ചു എന്ന് step by step രേഖപ്പെടുത്തുന്നു.
 * TraceFlow middleware ആണ് ഇതിലേക്ക് steps ചേർക്കുന്നത്. Domain code-ൽ ഒരു മാറ്റവുമില്ല.
 */
class FlowTrace
{
    /** @var array<int, array{type:string, label:string, detail:?string, ms:float}> */
    private array $steps = [];

    private float $start;

    public function __construct()
    {
        $this->start = microtime(true);
    }

    public function add(string $type, string $label, ?string $detail = null): void
    {
        $this->steps[] = [
            'type' => $type,
            'label' => $label,
            'detail' => $detail,
            'ms' => round((microtime(true) - $this->start) * 1000, 1),
        ];
    }

    public function steps(): array
    {
        return $this->steps;
    }
}
