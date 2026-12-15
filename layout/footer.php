<footer class="app-footer">
    <div class="footer-inner">
        <small>&copy; <?php echo date('Y'); ?> The Local Foods. All rights reserved.</small>
    </div>
</footer>

<dialog class="app-dialog action-confirm-dialog" id="actionConfirmDialog" aria-labelledby="actionConfirmTitle">
    <div class="action-confirm-icon" id="actionConfirmIcon" aria-hidden="true">!</div>
    <div class="action-confirm-copy">
        <p class="dialog-eyebrow" id="actionConfirmEyebrow">Please confirm</p>
        <h2 id="actionConfirmTitle">Confirm action</h2>
        <p id="actionConfirmMessage"></p>
    </div>
    <div class="action-confirm-footer">
        <button class="button button-secondary" type="button" data-confirm-cancel>Cancel</button>
        <button class="button button-success" type="button" data-confirm-submit>Confirm</button>
    </div>
</dialog>

<script src="../assets/app.js?v=39"></script>
</body>
</html>
