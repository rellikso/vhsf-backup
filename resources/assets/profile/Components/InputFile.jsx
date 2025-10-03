const InputFile = ({ name, handleChange, id, style = {}, accept = "" }) => {
  return (
    <input
      className="input-file w-full"
      id={id}
      type="file"
      name={name}
      onChange={(e) => handleChange(e)}
      style={style}
      accept={accept}
    />
  );
};

export default InputFile;
