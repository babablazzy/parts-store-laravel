@props(['url'])
{{-- Store wordmark. Text-based so it renders even when email clients block images. --}}
<tr>
<td class="header" style="padding: 24px 0 0;">
<table class="inner-body" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="brand-bar" align="left">
<a href="{{ $url }}" class="brand-name">{{ config('store.name') }}</a>
<p class="brand-tagline">{{ config('store.tagline') }}</p>
</td>
</tr>
</table>
</td>
</tr>
