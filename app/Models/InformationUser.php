<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformationUser extends Model
{
    protected $table = 'information_users';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'uf_f_name',
        'uf_m_name',
        'uf_l_name',
        'um_f_name',
        'um_m_name',
        'um_l_name',
        'gender',
        'community',
        'religion',
        'd_o_b',
        's_o_b',
        'p_o_b',
        'nationality_id',
        'marital_status',
        'hobbies',
        'o_address',
        'o_state_id',
        'o_city_id',
        'o_pincode',
        'o_std_code',
        'o_landline_num',
        'r_address',
        'r_state_id',
        'r_city_id',
        'r_pincode',
        'r_mobile_number',
        'r_std_code',
        'r_landline_num',
        'physically_challenged',
        'disability_id',
        'other_disability',
        'working_under',
        'other_orgn_name',
        'd_o_i_appoint',
        'present_emp_type',
        'dt_appoint_date',
        'period_of_appoint_dt',
        'name_o_p_orgn',
        'other_parent_organization',
        'nature_of_present_emp',
        'current_organization',
        'other_current_organization',
        'd_o_r',
        'present_post',
        'present_scale_pay',
        'present_grade_pay',
        'strt_dt_of_pay',
        'cont_reg_appoint_date',
        'belong_to_ci',
        'consolidated_emoluments',
        'statement',
        'additional_info',
        'vigilance_pdf',
        'caste_pdf',
        'current_status',
    ];

    protected function casts(): array
    {
        return [
            'd_o_b' => 'date',
            'd_o_i_appoint' => 'datetime',
            'dt_appoint_date' => 'datetime',
            'd_o_r' => 'datetime',
            'strt_dt_of_pay' => 'datetime',
            'cont_reg_appoint_date' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
