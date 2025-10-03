const Title = ({ text, style = {}, classes = "" }) => {
  return (
    <h1
      className={`title text-white text-[32px] leading-9 ${classes}`}
      style={style}
    >
      {text}
    </h1>
  );
};

export default Title;
