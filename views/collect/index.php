<?= $head ?>

<div id="ui">
    <div><button id="btnClear" title="Clear current sample (Ctrl+K)">Clear</button>
        <button id="btnSave" title="Save current sample (Enter)">Save sample</button>
        <button id="btnExport" title="Submit all samples" disabled>Submit</button>
        <button id="btnInfo" title="Find more info about this project"
            onclick="location='<?= $info_url ?>'">Info</button>
    </div>
    <div><span style="margin-left:.5rem;">Saved samples: <span id="counter">0</span> / <span id="target">5</span></span>
    </div>
</div>
<div id="toast"></div>
<canvas id="canvas"></canvas>