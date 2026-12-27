@props(['items'])
<div class="questions">
  @foreach ($items as $question => $answer)<details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>@endforeach
</div>
