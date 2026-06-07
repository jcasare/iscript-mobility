<x-mail::message>
# Welcome to {{ $brand }}, {{ $name }}.

{{ $invitedBy }} added you as a team member.

To finish setting up your account, choose a password using the secure link below.
The link is valid for 24 hours.

<x-mail::button :url="$resetUrl">
Set your password
</x-mail::button>

Your sign-in email is **{{ $email }}**.

If you weren't expecting this invitation, you can safely ignore the message.

Thanks,<br>
{{ $brand }}
</x-mail::message>
