<x-mail::message>
<img src="https://i.imgur.com/SRRjfe5.png" alt="InsysApp Logo" style="width: 100%; height: auto; margin-bottom: 20px;">



# Welcome, {{ $user->user_name }}!

Thank you for registering with **{{ config('app.name') }}**. Your account has been created and is ready to use.
Your temporary password is: {{ $temporaryPassword }}. Please log in and change your password as soon as possible for security reasons.

<x-mail::button :url="config('app.frontend_url', config('app.url'))">
Go to InsysApp Login
</x-mail::button>

If you did not create this account, you can safely ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>