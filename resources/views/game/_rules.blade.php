<fieldset class="field" style="border:0;padding:0">
    <legend style="font-size:14px;font-weight:600;color:#d6d7ce;margin-bottom:6px">Rule variants</legend>
    <label class="small" style="display:flex;gap:8px;align-items:flex-start;font-weight:500"><input type="checkbox" name="rules[]" value="capitals" style="width:auto;margin-top:5px" @checked(in_array('capitals', old('rules', [])))> <span><b>★ Capitals</b> — hold every capital to win. Shorter, tenser games.</span></label>
    <label class="small" style="display:flex;gap:8px;align-items:flex-start;font-weight:500"><input type="checkbox" name="rules[]" value="fog" style="width:auto;margin-top:5px" @checked(in_array('fog', old('rules', [])))> <span><b>Fog of war</b> — enemy armies are hidden unless they border you.</span></label>
    <label class="small" style="display:flex;gap:8px;align-items:flex-start;font-weight:500"><input type="checkbox" name="rules[]" value="neutral" style="width:auto;margin-top:5px" @checked(in_array('neutral', old('rules', [])))> <span><b>Neutral armies</b> — 2-player games only: a passive grey third side that blocks the way.</span></label>
</fieldset>
