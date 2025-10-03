const CustomLabel = ({ forInput = "", text, style = {}, classes = "" }) => {
  return (
    <label
      className={`label block text-white text-base font-semibold ${classes}`}
      htmlFor={forInput}
      style={style}
    >
      {text}
    </label>
  );
};

export default CustomLabel;
