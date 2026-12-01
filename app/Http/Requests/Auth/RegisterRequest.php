<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ho_ten' => ['required', 'string', 'min:2', 'max:100'],
            'ten_dang_nhap' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/\A[a-zA-Z0-9_.-]{3,50}\z/',
                'unique:nguoi_dung,ten_dang_nhap',
            ],
            'email' => ['required', 'email:rfc', 'max:150', 'unique:nguoi_dung,email'],
            'so_dien_thoai' => ['required', 'string', 'regex:/^(?:0|\+84)(?:3|5|7|8|9)\d{8}$/'],
            'mat_khau' => ['required', 'string', 'min:8', 'max:4096', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'ho_ten.required' => 'Vui lòng nhập họ và tên.',
            'ten_dang_nhap.required' => 'Vui lòng nhập tên đăng nhập.',
            'ten_dang_nhap.regex' => 'Tên đăng nhập chỉ gồm chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang (3–50 ký tự).',
            'ten_dang_nhap.unique' => 'Tên đăng nhập đã được sử dụng.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không đúng định dạng.',
            'email.unique' => 'Email này đã được đăng ký.',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại.',
            'so_dien_thoai.regex' => 'Số điện thoại Việt Nam không hợp lệ.',
            'mat_khau.required' => 'Vui lòng nhập mật khẩu.',
            'mat_khau.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'mat_khau.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ];
    }
}
