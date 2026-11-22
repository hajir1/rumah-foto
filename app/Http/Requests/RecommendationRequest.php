<?php

namespace App\Http\Requests;

use App\Services\RecommendationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Quiz answers sent with the partial reload that asks for a recommendation.
 */
class RecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'occasion' => ['required', Rule::in(array_keys(RecommendationService::OCCASIONS))],
            'people' => ['required', 'integer', 'min:1', 'max:300'],
            'style' => ['nullable', Rule::in(RecommendationService::STYLES)],
            'budget' => ['required', 'integer', 'min:100', 'max:10000'],
            'mua' => ['required', 'boolean'],
            'prints' => ['required', 'integer', 'min:0', 'max:50'],
        ];
    }

    /**
     * @return array{occasion: string, people: int, style: string, budget: int, mua: bool, prints: int}
     */
    public function answers(): array
    {
        return [
            'occasion' => $this->string('occasion')->toString(),
            'people' => $this->integer('people'),
            // Outdoor occasions skip the theme question.
            'style' => $this->string('style')->toString() ?: 'natural',
            'budget' => $this->integer('budget'),
            'mua' => $this->boolean('mua'),
            'prints' => $this->integer('prints'),
        ];
    }
}
