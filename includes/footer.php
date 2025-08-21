<?php
// includes/footer.php
?>
    </main>
    <footer style="
        background-color: #34495e;
        color: #ecf0f1;
        padding: 20px;
        text-align: center;
        border-top: 3px solid #1abc9c;
        box-shadow: 0 -4px 15px rgba(0,0,0,0.1);
        font-family: 'Poppins', sans-serif;
        position: relative;
        bottom: 0;
        width: 100%;
        animation: footerFadeIn 1s ease-in-out forwards;
        animation-delay: 1s;
        opacity: 0;
    ">
        <p style="margin: 0; font-size: 0.9rem; letter-spacing: 0.5px;">&copy; <?php echo date('Y'); ?> Toko Sembako. All rights reserved.</p>
    </footer>

    <!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/689c2173171f1719311f3033/1j2gu5b7j';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->

</body>
</html>

<style>
    @keyframes footerFadeIn {
        from {
            transform: translateY(20px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>