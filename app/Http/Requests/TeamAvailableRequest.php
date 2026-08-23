<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Models\Team;
use App\Models\TeamAvailable;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeamAvailableRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($teamAvailable = $this->route('teamAvailable')) {
            return $teamAvailable->team()->where('user_id', $user->id)->exists()
                && Carbon::parse($teamAvailable->date)->isAfter(today());
        }

        return Team::where('user_id', $user->id)->exists();
    }

    protected function prepareForValidation(): void
    {
        if ($this->user() && ! $this->user()->isAdmin()) {
            $this->merge([
                'team_id' => Team::where('user_id', $this->user()->id)->value('id'),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'team_id' => [
                'required',
                'integer',
                Rule::exists(Team::class, 'id')->when(
                    ! $this->user()->isAdmin(),
                    fn ($rule) => $rule->where('user_id', $this->user()->id)
                ),
            ],
            'date' => [
                'required',
                'date_format:Y-m-d',
                Rule::when(! $this->user()->isAdmin(), ['after:today']),
                Rule::unique(TeamAvailable::class)->where(function ($query) {
                    $query->where('team_id', $this->team_id);
                }),
            ],
            'members' => ['required', 'array', 'size:'.count(Member::DEFAULT_ROLES)],
            'members.*' => ['required', 'array'],
            'members.*.member_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists(Member::class, 'id')->where('team_id', $this->integer('team_id')),
            ],
            'members.*.is_available' => ['boolean'],
        ];

        if (in_array($this->method(), ['PUT', 'PATCH'])) {
            $teamAvailable = $this->route('teamAvailable');
            $rules['date'] = [
                'required',
                'date_format:Y-m-d',
                Rule::when(! $this->user()->isAdmin(), ['after:today']),
                Rule::unique(TeamAvailable::class)->where(function ($query) {
                    $query->where('team_id', $this->team_id);
                })->ignore($teamAvailable),
            ];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'members.required' => 'Please add at least one member.',
            'date.unique' => 'The Team Already book for this date.',
            'date.after' => 'The date must be a future date.',
        ];
    }
}
