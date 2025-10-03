const Preloader = ({ error, style = {} }) => {
  return (
    <div
      className="preloader-dot-animation w-full flex justify-center items-center h-24"
      style={{ borderBottom: "1px solid rgba(255, 255, 255, 0.1)", ...style }}
    >
      {error ? (
        <strong className="preloader-dot-animation__text block text-[20px] leading-[32px] text-center text-[#D10D24]">
          Something went wrong...
        </strong>
      ) : (
        <div className="main-dots-animation main-dots-animation--static"></div>
      )}
    </div>
  );
};

export default Preloader;
