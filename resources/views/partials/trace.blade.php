@if (session('flow_trace'))
<div class="card">
  <h2>Flow Inspector: ഇപ്പോൾ നടന്ന request-ന്റെ ഉള്ളിൽ</h2>
  <p class="hint">
    ഓരോ വരിയും ഒരു step ആണ്. നിറം നോക്കുക:
    <b class="t-container">container</b> = Service Container object ഉണ്ടാക്കി,
    <b class="t-sql">sql</b> = Repository/Eloquent query,
    <b class="t-tx">tx</b> = transaction,
    <b class="t-event">event</b> = Event dispatch,
    <b class="t-queue">queue</b> = Job queue-ൽ കയറി.
    Event <b>COMMIT-ന് ശേഷം</b> ആണ് വരുന്നത് എന്ന് ശ്രദ്ധിക്കുക (ShouldDispatchAfterCommit).
  </p>
  <ul class="trace">
    @foreach (session('flow_trace') as $step)
      <li>
        <span class="muted">{{ $step['ms'] }} ms</span>
        <span class="t-type t-{{ $step['type'] }}">{{ $step['type'] }}</span>
        <span>{{ $step['label'] }} @if ($step['detail']) <pre>{{ $step['detail'] }}</pre> @endif</span>
      </li>
    @endforeach
  </ul>
</div>
@endif
