@foreach ($proofs as $key => $code)@isset(\Paymenter\Extensions\Others\BloxentVisits\Tags::PROOFS[$key])<meta name="{{ \Paymenter\Extensions\Others\BloxentVisits\Tags::PROOFS[$key][1] }}" content="{{ $code }}">
@endisset @endforeach
