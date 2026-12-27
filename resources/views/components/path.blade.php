@props(['at'])
<ol class="path" aria-label="Order progress">
  @foreach (['Cart', 'Your details', 'Review', 'Payment'] as $step)
  <li @class(['done' => $loop->index < $at]) @if ($loop->index === $at) aria-current="step" @endif>{{ $step }}</li>
  @endforeach
</ol>
