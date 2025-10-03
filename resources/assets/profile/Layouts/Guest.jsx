import { useEffect } from 'react';
// import ApplicationLogo from '@/Components/ApplicationLogo';
// import { Link } from '@inertiajs/react';

export default function Guest({ children }) {
  function resizeHeight() {
    if (window.innerWidth < 481) {
      document.querySelector('.auth-form-guest').style.height =
        window.innerHeight + 'px';
    } else {
      if (document.querySelector('.auth-form-guest').getAttribute('style')) {
        document.querySelector('.auth-form-guest').removeAttribute('style');
      }
    }
  }

  useEffect(() => {
    resizeHeight();
    window.addEventListener('resize', resizeHeight);
    window.addEventListener('orientationchange', resizeHeight);

    return () => {
      window.removeEventListener('resize', resizeHeight);
      window.removeEventListener('orientationchange', resizeHeight);
    };
  }, []);

  return (
    // <div className="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
    <div
      className="min-h-screen flex justify-center items-center"
      style={{
        background:
          'radial-gradient(100.00% 100.00% at 100.00% -0.00%, rgba(217, 70, 176, 0.10) 0%, rgba(217, 70, 176, 0.00) 100%), radial-gradient(100.00% 100% at 0% 0%, rgba(94, 242, 227, 0.10) 0%, rgba(94, 242, 227, 0.00) 100%), #0C0D16'
      }}
    >
      {/* <div>
                <Link href="/">
                    <ApplicationLogo className="w-20 h-20 fill-current text-gray-500" />
                </Link>
            </div> */}

      {/* <div className="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg"> */}
      <div className="auth-form-guest w-full max-w-[432px] rounded-lg m-auto px-8 pt-4 pb-12 bg-[#181922] flex flex-col justify-center items-center overflow-y-auto border border-solid border-[#35363e]">
        {children}
      </div>
    </div>
  );
}
