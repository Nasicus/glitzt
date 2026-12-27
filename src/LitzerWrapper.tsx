import { FC } from "react";
import { useParams } from "react-router-dom";
import { Litzer } from "./Litzer.tsx";

export const LitzerWrapper: FC = () => {
  const { name, prefix, imageId, nameOrPrefix, nameOrImageId } = useParams();

  if (nameOrPrefix && nameOrImageId) {
    return nameOrImageId.endsWith(".gif") ? (
      <Litzer name={nameOrPrefix} imageId={nameOrImageId} />
    ) : (
      <Litzer prefix={nameOrPrefix} name={nameOrImageId} />
    );
  }

  return <Litzer name={name} prefix={prefix} imageId={imageId} />;
};
