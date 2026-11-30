<?php

namespace App\Livewire\Forms;

use App\Models\ComunicacionPlantilla;
use App\Services\Comunicaciones\Texto;
use Illuminate\Validation\Rule;
use Livewire\Form;

class PlantillaForm extends Form
{
    public ?int $id = null;

    public string $canal = 'email';
    public string $codigo = '';
    public string $nombre = '';
    public string $asunto = '';
    public string $contenido = '';
    /** WhatsApp: nombres de variable separados por coma, en el orden de {{1}}, {{2}}... */
    public string $variablesTxt = '';
    public string $wsp_nombre = '';
    public string $wsp_idioma = 'es_CL';
    public string $wsp_categoria = 'MARKETING';
    public string $wsp_estado = 'PENDING';
    public bool $marketing = true;
    public bool $activo = true;

    protected function rules(): array
    {
        $wsp = $this->canal === 'whatsapp';

        return [
            'canal'  => ['required', Rule::in(['email', 'whatsapp'])],
            'codigo' => ['required', 'alpha_dash', 'max:60',
                Rule::unique('comunicacion_plantillas', 'codigo')->where('canal', $this->canal)->ignore($this->id)],
            'nombre' => ['required', 'string', 'max:120'],
            'asunto' => [$wsp ? 'nullable' : 'required', 'string', 'max:200'],
            'contenido' => ['required', 'string', $wsp ? 'max:1024' : 'max:200000', function ($a, $v, $fail) use ($wsp) {
                if (!$wsp) {
                    return;
                }
                $pos = Texto::posiciones($v);
                if ($pos !== [] && $pos !== range(1, count($pos))) {
                    $fail('Las variables deben ser {{1}}, {{2}}, {{3}}... correlativas, sin saltos.');
                }
                if (count($this->listaVariables()) !== count($pos)) {
                    $fail('Indica un nombre de variable por cada {{n}} del texto (' . count($pos) . ' en total).');
                }
                if (preg_match('/\{\{\s*\d+\s*\}\}\s*$/', trim($v)) || preg_match('/^\s*\{\{\s*\d+\s*\}\}/', $v)) {
                    $fail('Meta no permite que el texto empiece o termine con una variable.');
                }
            }],
            'wsp_nombre'    => [$wsp ? 'required' : 'nullable', 'regex:/^[a-z0-9_]+$/', 'max:512'],
            'wsp_idioma'    => [$wsp ? 'required' : 'nullable', 'string', 'max:10'],
            'wsp_categoria' => [$wsp ? 'required' : 'nullable', Rule::in(['MARKETING', 'UTILITY', 'AUTHENTICATION'])],
            'wsp_estado'    => [$wsp ? 'required' : 'nullable', Rule::in(['PENDING', 'APPROVED', 'REJECTED', 'PAUSED', 'DISABLED', 'IN_APPEAL'])],
            'marketing'     => ['boolean'],
            'activo'        => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required'        => 'Este campo es obligatorio.',
            'max'             => 'Máximo :max caracteres.',
            'alpha_dash'      => 'Solo letras, números, guion y guion bajo.',
            'unique'          => 'Ya existe una plantilla con este código en el canal.',
            'wsp_nombre.regex' => 'Solo minúsculas, números y guion bajo (igual que en Meta).',
        ];
    }

    /** @return string[] */
    public function listaVariables(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->variablesTxt)), fn ($v) => $v !== ''));
    }

    public function setPlantilla(ComunicacionPlantilla $p): void
    {
        $this->id = $p->id;
        $this->canal = $p->canal;
        $this->codigo = $p->codigo;
        $this->nombre = $p->nombre;
        $this->asunto = (string) $p->asunto;
        $this->contenido = $p->contenido;
        $this->variablesTxt = implode(', ', $p->variables ?? []);
        $this->wsp_nombre = (string) $p->wsp_nombre;
        $this->wsp_idioma = $p->wsp_idioma ?: 'es_CL';
        $this->wsp_categoria = $p->wsp_categoria ?: 'MARKETING';
        $this->wsp_estado = $p->wsp_estado ?: 'PENDING';
        $this->marketing = (bool) $p->marketing;
        $this->activo = (bool) $p->activo;
    }

    public function guardar(): ComunicacionPlantilla
    {
        $this->validate();
        $wsp = $this->canal === 'whatsapp';

        $datos = [
            'canal'         => $this->canal,
            'codigo'        => trim($this->codigo),
            'nombre'        => trim($this->nombre),
            'asunto'        => $wsp ? null : trim($this->asunto),
            'contenido'     => $this->contenido,
            'variables'     => $wsp ? $this->listaVariables() : Texto::variables($this->contenido . ' ' . $this->asunto),
            'wsp_nombre'    => $wsp ? $this->wsp_nombre : null,
            'wsp_idioma'    => $wsp ? $this->wsp_idioma : null,
            'wsp_categoria' => $wsp ? $this->wsp_categoria : null,
            'wsp_estado'    => $wsp ? $this->wsp_estado : null,
            'marketing'     => $this->marketing,
            'activo'        => $this->activo,
        ];

        if ($this->id) {
            $p = ComunicacionPlantilla::findOrFail($this->id);
            $p->update($datos);

            return $p;
        }

        return ComunicacionPlantilla::create($datos + ['user_id' => auth()->id()]);
    }
}
